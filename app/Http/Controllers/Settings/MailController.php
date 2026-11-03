<?php

namespace App\Http\Controllers\Settings;

use App\Concerns\RespondsToHeadscale;
use App\Enums\ActivityAction;
use App\Enums\ActivityResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateMailSettingsRequest;
use App\Mail\TestEmail;
use App\Models\MailSetting;
use App\Services\ActivityLog;
use App\Services\MailSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MailController extends Controller
{
    use RespondsToHeadscale;

    public function __construct(
        private MailSettings $mailSettings,
        private ActivityLog $activity,
    ) {}

    /**
     * Show how mail is sent. The password never leaves the server, so the page
     * only learns whether one is set.
     */
    public function edit(): Response
    {
        $saved = $this->mailSettings->saved();

        return Inertia::render('settings/mail', [
            'source' => $saved === null ? 'environment' : 'saved',
            'host' => $saved->host ?? config('mail.mailers.smtp.host'),
            'port' => (int) ($saved->port ?? config('mail.mailers.smtp.port')),
            'username' => $saved === null ? config('mail.mailers.smtp.username') : $saved->username,
            'hasPassword' => filled($saved === null ? config('mail.mailers.smtp.password') : $saved->password),
            'fromAddress' => $saved->from_address ?? config('mail.from.address'),
            'fromName' => $saved->from_name ?? config('mail.from.name'),
            'digestTo' => $this->mailSettings->digestRecipient(),
            'digestDays' => $this->mailSettings->digestDays(),
            'digestSchedule' => config('headscale.digest.time').' '.config('app.schedule_timezone'),
        ]);
    }

    /**
     * Save the mail server. A blank password keeps the current one, and a
     * blank username clears it, since the server then takes no login.
     */
    public function update(UpdateMailSettingsRequest $request): RedirectResponse
    {
        $saved = $this->mailSettings->saved();
        $currentPassword = $saved === null ? config('mail.mailers.smtp.password') : $saved->password;
        $username = $request->input('username');

        ($saved ?? new MailSetting)->fill([
            'host' => $request->input('host'),
            'port' => $request->integer('port'),
            'username' => $username,
            'password' => $username === null ? null : ($request->input('password') ?? $currentPassword),
            'from_address' => $request->input('fromAddress'),
            'from_name' => $request->input('fromName'),
            'digest_to' => $request->input('digestTo'),
            'digest_days' => $request->integer('digestDays'),
        ])->save();

        $this->activity->record(ActivityAction::MailSettingsSaved, summary: $request->input('host'));

        return $this->backWithSuccess('Mail settings saved.');
    }

    /**
     * Forget the saved server and go back to the environment's settings.
     */
    public function destroy(): RedirectResponse
    {
        MailSetting::query()->delete();

        $this->activity->record(ActivityAction::MailSettingsReset);

        return $this->backWithSuccess('Mail settings reset.');
    }

    /**
     * Send a test email and report what the mail server said.
     */
    public function test(Request $request): RedirectResponse
    {
        $validated = $request->validate(['to' => ['required', 'email', 'max:255']]);

        if ($this->mailSettings->saved() === null && config('mail.default') !== 'smtp') {
            throw ValidationException::withMessages(['to' => 'No mail server is set up yet. Save one first.']);
        }

        $this->mailSettings->apply();

        try {
            Mail::to($validated['to'])->send(new TestEmail);
        } catch (TransportExceptionInterface $exception) {
            $this->activity->record(
                ActivityAction::TestEmailSent,
                result: ActivityResult::Failed,
                message: $exception->getMessage(),
            );

            throw ValidationException::withMessages(['to' => "The mail server refused it: {$exception->getMessage()}"]);
        }

        $this->activity->record(ActivityAction::TestEmailSent);

        return $this->backWithSuccess('Test email sent.');
    }
}
