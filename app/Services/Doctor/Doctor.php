<?php

namespace App\Services\Doctor;

use App\Enums\HeadscaleHealthState;
use App\Enums\PolicyStatus;
use App\Exceptions\HeadscaleConfigurationException;
use App\Exceptions\HeadscaleException;
use App\Mail\TestEmail;
use App\Models\User;
use App\Services\Headscale\ConfiguredApiKey;
use App\Services\Headscale\HeadscaleClient;
use App\Services\Headscale\HeadscaleStatusChecker;
use App\Services\Headscale\PolicyState;
use App\Services\MailSettings;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Checks a deployment against everything it needs to work, and reports each
 * answer rather than throwing. It is the one thing to run on a server that
 * isn't behaving, because most of what can go wrong lives in configuration
 * the app can see but a browser can't.
 *
 * A check that can't run says so instead of guessing: an unreachable server
 * makes every later question about it unanswerable, not failed.
 */
class Doctor
{
    private const string LARAVEL_DEFAULT_FROM = 'hello@example.com';

    private const int KEY_EXPIRY_WARNING_DAYS = 14;

    private const int QUEUE_STALL_MINUTES = 5;

    private const int BACKUP_STALE_DAYS = 8;

    /**
     * Only the services that work regardless of configuration are injected.
     * Anything that talks to headscale is resolved inside the checks, because
     * building that client is itself one of the things that can fail, and a
     * broken deployment is exactly when this runs.
     */
    public function __construct(
        private readonly ConfiguredApiKey $configuredKey,
        private readonly MailSettings $mailSettings,
        private readonly Migrator $migrator,
    ) {}

    /**
     * @return list<DoctorCheck>
     */
    public function run(): array
    {
        return [
            ...$this->checkApp(),
            ...$this->checkStorage(),
            ...$this->checkDatabase(),
            ...$this->checkHeadscale(),
            ...$this->checkQueue(),
            ...$this->checkSchedule(),
            ...$this->checkMail(),
        ];
    }

    /**
     * Send a real test email, reporting what the mail server said. This is the
     * only part of the doctor that changes anything outside the app.
     */
    public function sendTestEmail(string $recipient): DoctorCheck
    {
        $this->mailSettings->apply();

        try {
            Mail::to($recipient)->send(new TestEmail);
        } catch (TransportExceptionInterface $exception) {
            return DoctorCheck::fail('Mail', 'Test email', "The mail server refused it: {$exception->getMessage()}");
        }

        return DoctorCheck::ok('Mail', 'Test email', "Sent to {$recipient}. If it doesn't arrive, look in the spam folder and at the server's logs.");
    }

    /**
     * @return list<DoctorCheck>
     */
    private function checkApp(): array
    {
        $checks = [];

        $version = $this->version();

        $checks[] = $version === null
            ? DoctorCheck::warn('App', 'Version', 'No VERSION file, so this build cannot be identified.')
            : DoctorCheck::ok('App', 'Version', $version);

        $environment = (string) config('app.env');
        $isDebugging = (bool) config('app.debug');
        $isDevelopment = in_array($environment, ['local', 'testing'], true);

        $checks[] = match (true) {
            $isDebugging && ! $isDevelopment => DoctorCheck::fail('App', 'Environment', "{$environment} with APP_DEBUG on, which shows configuration in stack traces. Set APP_DEBUG=false."),
            $isDebugging => DoctorCheck::ok('App', 'Environment', "{$environment}, with debug output on."),
            default => DoctorCheck::ok('App', 'Environment', $environment),
        };

        $key = config('app.key');

        $checks[] = is_string($key) && $key !== ''
            ? DoctorCheck::ok('App', 'App key', 'Set, so saved mail passwords can be read.')
            : DoctorCheck::fail('App', 'App key', 'No APP_KEY. Generate one with php artisan key:generate.');

        $driver = (string) config('headscale.driver');

        $checks[] = match ($driver) {
            'http' => DoctorCheck::ok('App', 'Driver', 'http, so the pages show your server.'),
            'fake' => DoctorCheck::warn('App', 'Driver', 'fake, so every page shows made-up data. Set HEADSCALE_DRIVER=http to see your server.'),
            default => DoctorCheck::fail('App', 'Driver', "[{$driver}] is not a driver. Use http, or fake for a demo."),
        };

        return $checks;
    }

    /**
     * @return list<DoctorCheck>
     */
    private function checkStorage(): array
    {
        $paths = array_values(array_unique([
            storage_path('logs'),
            storage_path('framework'),
            ...$this->databaseDirectory(),
        ]));

        $unwritable = array_values(array_filter($paths, fn (string $path): bool => ! is_writable($path)));

        return [
            $unwritable === []
                ? DoctorCheck::ok('Storage', 'Writable paths', 'All '.count($paths).' writable.')
                : DoctorCheck::fail('Storage', 'Writable paths', 'Not writable: '.implode(', ', $unwritable).'. Check who owns them.'),
        ];
    }

    /**
     * @return list<DoctorCheck>
     */
    private function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $exception) {
            return [DoctorCheck::fail('Database', 'Connection', "Can't connect: {$exception->getMessage()}")];
        }

        $checks = [DoctorCheck::ok('Database', 'Connection', (string) config('database.default'))];

        $pending = $this->pendingMigrations();

        $checks[] = match (true) {
            $pending === null => DoctorCheck::fail('Database', 'Migrations', 'Nothing has been migrated yet. Run php artisan migrate.'),
            $pending === 0 => DoctorCheck::ok('Database', 'Migrations', 'Up to date.'),
            default => DoctorCheck::fail('Database', 'Migrations', "{$pending} waiting to run. Run php artisan migrate."),
        };

        $admins = User::query()->count();

        $checks[] = match (true) {
            $admins === 0 => DoctorCheck::fail('Database', 'Admin account', 'None, so nobody can log in. Create one with php artisan headscale:admin you@example.com.'),
            $admins === 1 => DoctorCheck::ok('Database', 'Admin account', 'One, as this app expects.'),
            default => DoctorCheck::warn('Database', 'Admin account', "{$admins} accounts exist, but this app is built for one."),
        };

        return $checks;
    }

    /**
     * @return list<DoctorCheck>
     */
    private function checkHeadscale(): array
    {
        $driver = (string) config('headscale.driver');

        if ($driver !== 'http') {
            return [DoctorCheck::warn('Headscale', 'Server', $driver === 'fake'
                ? 'Not checked, because the fake driver is on.'
                : 'Not checked, because the driver is not http.')];
        }

        $url = (string) config('headscale.url');
        $prefix = $this->configuredKey->displayPrefix();

        if ($url === '' || $prefix === null) {
            return [DoctorCheck::fail('Headscale', 'Settings', 'HEADSCALE_URL and HEADSCALE_API_KEY must both be set. Nothing else could be checked.')];
        }

        $checks = [DoctorCheck::ok('Headscale', 'Settings', "{$url}, with key {$prefix}")];

        if ((bool) config('headscale.insecure_tls')) {
            $checks[] = DoctorCheck::warn('Headscale', 'TLS', 'Certificates are not being verified, because HEADSCALE_INSECURE_TLS is on.');
        }

        try {
            $client = app(HeadscaleClient::class);
            $status = app(HeadscaleStatusChecker::class)->check();
        } catch (HeadscaleConfigurationException $exception) {
            $checks[] = DoctorCheck::fail('Headscale', 'Settings', $exception->getMessage());

            return $checks;
        }

        $checks[] = match ($status->state) {
            HeadscaleHealthState::Healthy => DoctorCheck::ok('Headscale', 'Reachable', $status->message),
            HeadscaleHealthState::Degraded => DoctorCheck::warn('Headscale', 'Reachable', $status->message),
            HeadscaleHealthState::Unreachable => DoctorCheck::fail('Headscale', 'Reachable', $status->message),
        };

        if ($status->state === HeadscaleHealthState::Unreachable) {
            $checks[] = DoctorCheck::warn('Headscale', 'Server checks', 'Skipped the API key, tailnet and policy, because the server did not answer.');
        } else {
            $checks = [
                ...$checks,
                ...$this->checkApiKey($client, $prefix),
                ...$this->checkTailnet($client),
                ...$this->checkPolicy(new PolicyState($client)),
            ];
        }

        $domain = config('headscale.base_domain');

        $checks[] = is_string($domain) && $domain !== ''
            ? DoctorCheck::ok('Headscale', 'Base domain', $domain)
            : DoctorCheck::warn('Headscale', 'Base domain', 'Not set, so MagicDNS names are not shown. Set HEADSCALE_BASE_DOMAIN.');

        return $checks;
    }

    /**
     * Confirm the server still knows the key this app runs on. An expired or
     * deleted key is the usual reason a working deployment stops working.
     *
     * @return list<DoctorCheck>
     */
    private function checkApiKey(HeadscaleClient $headscale, string $prefix): array
    {
        try {
            $keys = $headscale->listApiKeys();
        } catch (HeadscaleException $exception) {
            return [DoctorCheck::fail('Headscale', 'API key', "Couldn't list the server's keys: {$exception->userMessage()}")];
        }

        $configured = array_find($keys, fn ($key): bool => $this->configuredKey->matches($key));

        if ($configured === null) {
            return [DoctorCheck::fail('Headscale', 'API key', "The server doesn't list {$prefix}. Create a key with headscale apikeys create and set HEADSCALE_API_KEY.")];
        }

        if ($configured->expiration === null) {
            return [DoctorCheck::ok('Headscale', 'API key', "{$prefix} has no expiry date.")];
        }

        $expiry = Carbon::parse($configured->expiration);

        if ($expiry->isPast()) {
            return [DoctorCheck::fail('Headscale', 'API key', "{$prefix} expired {$expiry->diffForHumans()}. Create a new key with headscale apikeys create and set HEADSCALE_API_KEY.")];
        }

        $days = (int) round(now()->diffInDays($expiry, absolute: true));

        return [$days <= self::KEY_EXPIRY_WARNING_DAYS
            ? DoctorCheck::warn('Headscale', 'API key', "{$prefix} expires {$expiry->diffForHumans()}. Create a replacement before it does.")
            : DoctorCheck::ok('Headscale', 'API key', "{$prefix} expires in {$days} days."),
        ];
    }

    /**
     * Read some real data, which answers whether this deployment can see the
     * tailnet at all. Counting is the cheapest question with a useful answer.
     *
     * @return list<DoctorCheck>
     */
    private function checkTailnet(HeadscaleClient $headscale): array
    {
        try {
            $nodes = count($headscale->listNodes());
            $users = count($headscale->listUsers());
            $keys = count($headscale->listPreAuthKeys());
        } catch (HeadscaleException $exception) {
            return [DoctorCheck::fail('Headscale', 'Tailnet', "Couldn't read the tailnet: {$exception->userMessage()}")];
        }

        $counts = implode(', ', [
            Str::plural('device', $nodes, prependCount: true),
            Str::plural('user', $users, prependCount: true),
            Str::plural('pre-auth key', $keys, prependCount: true),
        ]);

        return [$nodes === 0 && $users === 0
            ? DoctorCheck::warn('Headscale', 'Tailnet', "The server answered, but holds nothing yet: {$counts}.")
            : DoctorCheck::ok('Headscale', 'Tailnet', $counts),
        ];
    }

    /**
     * @return list<DoctorCheck>
     */
    private function checkPolicy(PolicyState $policy): array
    {
        try {
            $snapshot = $policy->load();
        } catch (HeadscaleException $exception) {
            return [DoctorCheck::fail('Headscale', 'Policy', "Couldn't read the policy: {$exception->userMessage()}")];
        }

        return [match ($snapshot->status) {
            PolicyStatus::Stored => DoctorCheck::ok('Headscale', 'Policy', 'Kept in the database, so this app can edit it.'),
            PolicyStatus::NotSet => DoctorCheck::warn('Headscale', 'Policy', 'Database mode with no policy saved yet, so nothing is allowed. Write one on the Policy page.'),
            PolicyStatus::FileBacked => DoctorCheck::warn('Headscale', 'Policy', "Comes from a file, so this app can only show it. Set policy.mode to database in headscale's config.yaml to edit it here."),
            PolicyStatus::FileMissing => DoctorCheck::fail('Headscale', 'Policy', "Headscale is set to read a policy file it can't find, so it is rejecting policy requests."),
        }];
    }

    /**
     * @return list<DoctorCheck>
     */
    private function checkQueue(): array
    {
        $connection = (string) config('queue.default');

        if ($connection !== 'database') {
            return [DoctorCheck::ok('Queue', 'Connection', "{$connection}, which this check can't look inside.")];
        }

        if (! Schema::hasTable('jobs')) {
            return [DoctorCheck::fail('Queue', 'Connection', 'The jobs table is missing, so bulk actions cannot be queued. Run php artisan migrate.')];
        }

        $waiting = DB::table('jobs')->count();
        $oldest = DB::table('jobs')->min('available_at');
        $failed = DB::table('failed_jobs')->count();

        $checks = [];

        $stalledFor = is_numeric($oldest) ? (int) now()->diffInMinutes(Carbon::createFromTimestamp($oldest), absolute: true) : 0;

        $checks[] = match (true) {
            $waiting === 0 => DoctorCheck::ok('Queue', 'Pending jobs', 'None waiting.'),
            $stalledFor >= self::QUEUE_STALL_MINUTES => DoctorCheck::warn('Queue', 'Pending jobs', "{$waiting} waiting, the oldest for {$stalledFor} minutes. Bulk actions need php artisan queue:work running."),
            default => DoctorCheck::ok('Queue', 'Pending jobs', "{$waiting} waiting, which a running worker will clear."),
        };

        $checks[] = $failed === 0
            ? DoctorCheck::ok('Queue', 'Failed jobs', 'None.')
            : DoctorCheck::warn('Queue', 'Failed jobs', "{$failed} failed. Read them with php artisan queue:failed.");

        return $checks;
    }

    /**
     * Whether the scheduler is running can't be asked directly, so the weekly
     * backup stands in for it: a recent backup file means something ran.
     *
     * @return list<DoctorCheck>
     */
    private function checkSchedule(): array
    {
        $backups = File::glob(storage_path('backups').'/database-*.sqlite');

        $written = array_values(array_filter(
            array_map(fn (string $backup): int|false => filemtime($backup), $backups),
            fn (int|false $time): bool => $time !== false,
        ));

        $newest = $written === [] ? null : max($written);

        $checks = [];

        if ($newest === null) {
            $checks[] = DoctorCheck::warn('Schedule', 'Weekly backup', 'None written yet, which is expected in the first week and otherwise means php artisan schedule:work is not running.');
        } else {
            $age = (int) now()->diffInDays(Carbon::createFromTimestamp($newest), absolute: true);

            $checks[] = $age > self::BACKUP_STALE_DAYS
                ? DoctorCheck::warn('Schedule', 'Weekly backup', "The newest is {$age} days old, so the scheduler has probably stopped. Check php artisan schedule:work.")
                : DoctorCheck::ok('Schedule', 'Weekly backup', count($written).' kept, the newest '.$age.' days old.');
        }

        $recipient = $this->mailSettings->digestRecipient();
        $time = config('headscale.digest.time').' '.config('app.schedule_timezone');

        $checks[] = is_string($recipient) && $recipient !== ''
            ? DoctorCheck::ok('Schedule', 'Expiry digest', "To {$recipient} at {$time}, looking {$this->mailSettings->digestDays()} days ahead.")
            : DoctorCheck::warn('Schedule', 'Expiry digest', 'No recipient, so no digest is sent. Set one on the Mail settings page or with HEADSCALE_DIGEST_TO.');

        return $checks;
    }

    /**
     * @return list<DoctorCheck>
     */
    private function checkMail(): array
    {
        $saved = $this->mailSettings->saved();
        $mailer = (string) config('mail.default');

        $checks = [];

        if ($saved !== null) {
            $checks[] = DoctorCheck::ok('Mail', 'Server', "{$saved->host}:{$saved->port}, from the settings page.");
            $checks[] = $this->checkFromAddress($saved->from_address);

            return $checks;
        }

        $host = (string) config('mail.mailers.smtp.host');

        $checks[] = match (true) {
            $mailer === 'smtp' && $host !== '' => DoctorCheck::ok('Mail', 'Server', "{$host}:".config('mail.mailers.smtp.port').', from MAIL_* settings.'),
            $mailer === 'smtp' => DoctorCheck::fail('Mail', 'Server', 'MAIL_MAILER is smtp but MAIL_HOST is empty, so sending will fail.'),
            default => DoctorCheck::warn('Mail', 'Server', "MAIL_MAILER is {$mailer}, so mail is not delivered anywhere. Set a server here or on the Mail settings page."),
        };

        $checks[] = $this->checkFromAddress((string) config('mail.from.address'));

        return $checks;
    }

    private function checkFromAddress(string $address): DoctorCheck
    {
        return $address === '' || $address === self::LARAVEL_DEFAULT_FROM
            ? DoctorCheck::warn('Mail', 'From address', "Still {$address}, which many mail servers reject. Use an address your server will send as.")
            : DoctorCheck::ok('Mail', 'From address', $address);
    }

    private function version(): ?string
    {
        $path = base_path('VERSION');

        if (! File::exists($path)) {
            return null;
        }

        $version = trim(File::get($path));

        return $version === '' ? null : $version;
    }

    /**
     * How many migrations have not run, or null when nothing has.
     */
    private function pendingMigrations(): ?int
    {
        if (! $this->migrator->repositoryExists()) {
            return null;
        }

        $paths = [database_path('migrations'), ...$this->migrator->paths()];
        $files = array_keys($this->migrator->getMigrationFiles($paths));

        return count(array_diff($files, $this->migrator->getRepository()->getRan()));
    }

    /**
     * The directory holding a SQLite database, which has to stay writable for
     * the database itself to be.
     *
     * @return list<string>
     */
    private function databaseDirectory(): array
    {
        $connection = (string) config('database.default');

        if (config("database.connections.{$connection}.driver") !== 'sqlite') {
            return [];
        }

        $database = config("database.connections.{$connection}.database");

        return is_string($database) && $database !== ':memory:' ? [dirname($database)] : [];
    }
}
