<?php

namespace App\Actions;

use App\Data\ArrNotification;
use App\Data\ArrWebhookStatus;
use App\Enums\ArrWebhookState;
use App\Http\Integrations\Arr\Requests\GetNotifications;
use App\Models\ArrConnection;
use Illuminate\Support\Str;
use JsonException;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Exceptions\Request\Statuses\NotFoundException;
use Saloon\Exceptions\Request\Statuses\UnauthorizedException;

final class CheckArrWebhook
{
    public function handle(ArrConnection $connection, #[\SensitiveParameter] string $apiKey): ArrWebhookStatus
    {
        $apiVersion = $connection->api_version ?? 'v3';
        $label = $connection->type->label();

        try {
            $request = new GetNotifications($apiVersion);
            $notifications = $request->createDtoFromResponse($connection->connector()->send($request));
        } catch (FatalRequestException $exception) {
            return new ArrWebhookStatus(ArrWebhookState::Unreachable, "Can't reach {$connection->url}: {$this->reason($exception)}");
        } catch (UnauthorizedException) {
            return new ArrWebhookStatus(ArrWebhookState::Unauthorized, "{$label} rejected the API key. Copy it from {$label}'s Settings → General → Security.");
        } catch (NotFoundException) {
            return new ArrWebhookStatus(ArrWebhookState::Unreachable, "No {$label} answered at {$connection->url}.");
        } catch (RequestException $exception) {
            return new ArrWebhookStatus(ArrWebhookState::Unreachable, "{$label} answered with HTTP {$exception->getStatus()}.");
        } catch (JsonException) {
            return new ArrWebhookStatus(ArrWebhookState::Unreachable, "{$connection->url} answered, but not like {$label} does.");
        }

        $webhooks = $notifications->filter(fn (ArrNotification $notification): bool => $notification->isWebhook());

        $existing = $webhooks->first(fn (ArrNotification $notification): bool => $notification->pointsToConnection($connection))
            ?? $webhooks->first(fn (ArrNotification $notification): bool => Str::is(SetupArrWebhook::WEBHOOK_NAME, $notification->name, ignoreCase: true));

        if ($existing === null) {
            return new ArrWebhookStatus(ArrWebhookState::Missing);
        }

        if (! $existing->pointsToConnection($connection)) {
            return new ArrWebhookStatus(ArrWebhookState::Outdated, 'The webhook URL does not point to this Cdarr connection.');
        }

        if (! $this->hasCurrentApiKey($existing->url, $apiKey)) {
            return new ArrWebhookStatus(ArrWebhookState::Outdated, 'The webhook API key is out of date.');
        }

        if ($connection->cdarr_url !== null && ! $this->matchesCdarrUrl($existing->url, $connection->cdarr_url)) {
            return new ArrWebhookStatus(ArrWebhookState::Outdated, 'The webhook URL does not match the saved Cdarr URL.');
        }

        // 1 = POST in Sonarr/Radarr's WebhookMethod enum
        if ($existing->method !== null && $existing->method !== 1) {
            return new ArrWebhookStatus(ArrWebhookState::Outdated, 'The webhook method is not set to POST.');
        }

        $missingTriggers = collect($connection->type->requiredWebhookTriggers())
            ->filter(fn (string $name, string $key): bool => ! ($existing->triggers[$key] ?? false))
            ->values();

        if ($missingTriggers->isNotEmpty()) {
            return new ArrWebhookStatus(
                ArrWebhookState::Outdated,
                'Missing required triggers: '.$missingTriggers->join(', ').'.',
            );
        }

        return new ArrWebhookStatus(ArrWebhookState::Configured);
    }

    private function hasCurrentApiKey(?string $url, #[\SensitiveParameter] string $apiKey): bool
    {
        if ($url === null) {
            return false;
        }

        $query = parse_url($url, PHP_URL_QUERY);

        if (! is_string($query)) {
            return false;
        }

        parse_str($query, $params);

        return is_string($params['apikey'] ?? null) && hash_equals($apiKey, $params['apikey']);
    }

    private function matchesCdarrUrl(?string $url, string $cdarrUrl): bool
    {
        return $url !== null && Str::startsWith($url, Str::rtrim($cdarrUrl, '/').'/api/v1/webhook/');
    }

    private function reason(FatalRequestException $exception): string
    {
        return Str::of($exception->getMessage())->after('cURL error ')->after(': ')->before(' (see ')->trim()->rtrim('.')->append('.')->toString();
    }
}
