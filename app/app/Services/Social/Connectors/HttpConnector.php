<?php

namespace App\Services\Social\Connectors;

use App\Models\ApiRawPayload;
use App\Models\SyncLog;
use App\Services\Social\Contracts\SocialConnector;
use App\Services\Social\Exceptions\ConnectorException;
use App\Services\Social\Exceptions\TransientApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Socle HTTP commun : délais, nouvelles tentatives sur erreurs réseau / 5xx, comptage des appels
 * et conservation des réponses brutes (jetons retirés) pour le diagnostic.
 */
abstract class HttpConnector implements SocialConnector
{
    /** Clés jamais conservées dans les réponses brutes. */
    private const SECRET_KEYS = ['access_token', 'refresh_token', 'client_secret', 'id_token'];

    protected ?SyncLog $log = null;

    protected int $calls = 0;

    /** @var list<string> */
    protected array $warnings = [];

    public function withLog(?SyncLog $log): static
    {
        $this->log = $log;
        $this->calls = 0;
        $this->warnings = [];

        return $this;
    }

    public function apiCalls(): int
    {
        return $this->calls;
    }

    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * Traduit une réponse en erreur métier (jeton expiré, permission, quota…) ou ne fait rien si elle est valide.
     *
     * @throws ConnectorException
     */
    abstract protected function guard(Response $response): void;

    protected function http(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout(30)
            ->connectTimeout(10)
            ->retry(3, fn (int $attempt): int => $attempt * 1000, function (\Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && $exception->response->serverError());
            }, throw: false);
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    protected function send(string $endpoint, callable $call): Response
    {
        $this->calls++;

        try {
            $response = $call($this->http());
        } catch (ConnectionException $exception) {
            throw new TransientApiException('Plateforme injoignable : '.$exception->getMessage(), 'connection');
        }

        $this->record($endpoint, $response);
        $this->guard($response);

        return $response;
    }

    protected function warn(string $message): void
    {
        $this->warnings[] = $message;
    }

    private function record(string $endpoint, Response $response): void
    {
        if ($this->log === null) {
            return;
        }

        $payload = $response->json();

        ApiRawPayload::query()->create([
            'sync_log_id' => $this->log->id,
            'endpoint' => Str::limit($endpoint, 490, ''),
            'http_status' => $response->status(),
            'payload' => is_array($payload) ? $this->withoutSecrets($payload) : ['body' => Str::limit($response->body(), 2000)],
            'fetched_at' => now(),
        ]);
    }

    /**
     * @param  array<mixed>  $payload
     * @return array<mixed>
     */
    private function withoutSecrets(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (is_string($key) && in_array($key, self::SECRET_KEYS, true)) {
                $payload[$key] = '[retiré]';
            } elseif (is_array($value)) {
                $payload[$key] = $this->withoutSecrets($value);
            }
        }

        return $payload;
    }

    /** Durée ISO 8601 (PT1H2M3S) en secondes. */
    protected static function isoDuration(?string $duration): ?int
    {
        if ($duration === null || preg_match('/^P(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/', $duration, $parts) !== 1) {
            return null;
        }

        return ((int) ($parts[1] ?? 0)) * 86400 + ((int) ($parts[2] ?? 0)) * 3600 + ((int) ($parts[3] ?? 0)) * 60 + (int) ($parts[4] ?? 0);
    }
}
