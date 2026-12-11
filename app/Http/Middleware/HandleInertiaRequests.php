<?php

namespace App\Http\Middleware;

use App\Actions\CheckSystemHealth;
use App\Data\HostSettings;
use App\Data\UiSettings;
use App\Enums\ConversionStatus;
use App\Models\Conversion;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'instanceName' => fn (): string => HostSettings::current()->instanceName,
            'uiSettings' => fn (): array => UiSettings::current()->toArray(),
            'canLogout' => fn (): bool => $request->user() !== null && ! (bool) $request->attributes->get('auth_bypassed', false),
            'currentUsername' => fn (): ?string => $request->user() instanceof User ? $request->user()->username : null,
            'queueCount' => fn (): int => $request->user() !== null
                ? Conversion::query()->whereIn('status', ConversionStatus::active())->count()
                : 0,
            'systemHealth' => fn (): ?array => $request->user() !== null
                ? $this->healthSummary()
                : null,
        ];
    }

    /**
     * @return array{count: int, type: ?string}
     */
    private function healthSummary(): array
    {
        $checks = app(CheckSystemHealth::class)->latest();

        return [
            'count' => $checks->count(),
            'type' => $checks->first()?->type->value,
        ];
    }
}
