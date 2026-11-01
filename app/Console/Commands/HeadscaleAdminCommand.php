<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;

#[Signature('headscale:admin {email : Email address the admin logs in with} {--name=Admin : Display name for a newly created admin}')]
#[Description('Create the single admin account, or reset its password')]
class HeadscaleAdminCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->components->error("[{$email}] is not a valid email address.");

            return self::FAILURE;
        }

        $admin = User::query()->first();

        if ($admin !== null && $admin->email !== $email) {
            $this->components->error("An admin already exists ({$admin->email}). This app has a single admin account: pass that email to reset its password.");

            return self::FAILURE;
        }

        $isNewAdmin = $admin === null;

        $admin ??= new User(['email' => $email, 'name' => (string) $this->option('name')]);
        $admin->password = $this->promptForPassword();
        $admin->save();

        $this->components->info($isNewAdmin ? "Admin {$email} created." : "Password reset for {$email}.");

        return self::SUCCESS;
    }

    /**
     * Prompt for the new password twice with hidden input.
     */
    private function promptForPassword(): string
    {
        $password = password(
            label: 'Password',
            required: true,
            validate: ['password' => ['required', Password::defaults()]],
        );

        password(
            label: 'Confirm password',
            required: true,
            validate: fn (string $confirmation): ?string => $confirmation === $password
                ? null
                : 'The passwords do not match.',
        );

        return $password;
    }
}
