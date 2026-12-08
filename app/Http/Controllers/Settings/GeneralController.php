<?php

namespace App\Http\Controllers\Settings;

use App\Actions\EnsureApiKey;
use App\Data\BackupSettings;
use App\Data\HostSettings;
use App\Enums\AuthenticationRequired;
use App\Enums\CertificateValidation;
use App\Enums\LogLevel;
use App\Http\Controllers\Controller;
use App\Http\Middleware\TrustConfiguredProxies;
use App\Http\Requests\Settings\GeneralSettingsUpdateRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class GeneralController extends Controller
{
    public function edit(EnsureApiKey $ensureApiKey): Response
    {
        return Inertia::render('settings/General', [
            ...HostSettings::current()->toArray(),
            'authenticationRequired' => AuthenticationRequired::current()->value,
            'authenticationRequiredOptions' => AuthenticationRequired::options(),
            'username' => User::query()->value('username'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'apiKey' => $ensureApiKey->handle(),
            'certificateValidation' => CertificateValidation::current()->value,
            'certificateValidationOptions' => CertificateValidation::options(),
            'trustedNetworks' => (string) (Setting::read(TrustConfiguredProxies::SETTING) ?? ''),
            'logLevel' => LogLevel::current()->value,
            'logLevelOptions' => LogLevel::options(),
            'logRetentionDays' => LogLevel::retentionDays(),
            ...BackupSettings::current()->toArray(),
        ]);
    }

    public function update(GeneralSettingsUpdateRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): ?User {
            if ($request->hasAny(['instance_name', 'application_url'])) {
                $currentHost = HostSettings::current();

                new HostSettings(
                    instanceName: $request->has('instance_name')
                        ? $request->string('instance_name')->toString()
                        : $currentHost->instanceName,
                    applicationUrl: $request->has('application_url')
                        ? ($request->filled('application_url') ? $request->string('application_url')->toString() : null)
                        : $currentHost->applicationUrl,
                )->save();
            }

            $request->enum('authentication_required', AuthenticationRequired::class)?->save();
            $request->enum('certificate_validation', CertificateValidation::class)?->save();

            if ($request->has('trusted_networks')) {
                $trusted = trim($request->string('trusted_networks')->toString());

                if ($trusted !== '') {
                    Setting::write(TrustConfiguredProxies::SETTING, $trusted);
                } else {
                    Setting::forget(TrustConfiguredProxies::SETTING);
                }
            }

            $request->enum('log_level', LogLevel::class)?->save();

            if ($request->has('log_retention_days')) {
                LogLevel::saveRetentionDays($request->integer('log_retention_days'));
            }

            if ($request->hasAny(['backup_interval_days', 'backup_retention_days'])) {
                $currentBackup = BackupSettings::current();

                new BackupSettings(
                    intervalDays: $request->has('backup_interval_days')
                        ? $request->integer('backup_interval_days')
                        : $currentBackup->intervalDays,
                    retentionDays: $request->has('backup_retention_days')
                        ? $request->integer('backup_retention_days')
                        : $currentBackup->retentionDays,
                )->save();
            }

            if ($request->usesExternalAuthentication()) {
                return null;
            }

            $user = $request->credentials() ?? new User;
            $user->fill(
                $request->safe()->collect()->only(['username', 'password'])->filter(fn (?string $value): bool => filled($value))->all(),
            )->save();

            return $user;
        });

        if ($user !== null && ! $request->user() instanceof User) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Settings saved.')]);

        return back();
    }
}
