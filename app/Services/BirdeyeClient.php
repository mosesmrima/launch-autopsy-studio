<?php

namespace App\Services;

use App\Models\ApiCall;
use App\Models\ScanRun;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BirdeyeClient
{
    private int $lastCallAt = 0;

    public function __construct(
        private readonly ?string $apiKey = null,
        private readonly ?string $baseUrl = null,
        private readonly ?int $rateLimitMs = null,
    ) {}

    public function get(string $endpoint, array $params = [], ?ScanRun $scanRun = null, ?string $chain = null): ?array
    {
        $apiKey = $this->apiKey ?: config('birdeye.api_key');
        $baseUrl = rtrim($this->baseUrl ?: config('birdeye.base_url'), '/');
        $chain = $chain ?: config('birdeye.chain');

        if (! $apiKey) {
            ApiCall::create([
                'scan_run_id' => $scanRun?->id,
                'chain' => $chain,
                'endpoint' => $endpoint,
                'params' => $params,
                'status_code' => null,
                'duration_ms' => 0,
                'error' => 'Missing BIRDEYE_API_KEY',
                'called_at' => now(),
            ]);

            return null;
        }

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->throttle();
            $startedAt = microtime(true);
            $response = null;
            $error = null;

            try {
                $response = Http::withHeaders([
                    'accept' => 'application/json',
                    'X-API-KEY' => $apiKey,
                    'x-chain' => $chain,
                ])->timeout(20)->get($baseUrl.$endpoint, $params);
            } catch (\Throwable $exception) {
                $error = Str::limit($exception->getMessage(), 240);
            }

            $duration = (int) round((microtime(true) - $startedAt) * 1000);
            $payload = $response instanceof Response ? $response->json() : null;
            $status = $response instanceof Response ? $response->status() : null;

            ApiCall::create([
                'scan_run_id' => $scanRun?->id,
                'chain' => $chain,
                'endpoint' => $endpoint,
                'params' => $params,
                'status_code' => $status,
                'duration_ms' => $duration,
                'response_hash' => $payload ? hash('sha256', json_encode($payload)) : null,
                'error' => $error ?: ($response?->successful() ? null : Str::limit((string) $response?->body(), 240)),
                'called_at' => now(),
            ]);

            if ($response?->status() === 429 && $attempt < 3) {
                sleep(4);

                continue;
            }

            if (! $response?->successful()) {
                return null;
            }

            return is_array($payload) ? $payload : null;
        }

        return null;
    }

    private function throttle(): void
    {
        $rateLimitMs = $this->rateLimitMs ?: (int) config('birdeye.rate_limit_ms', 1500);

        try {
            Cache::lock('birdeye-client-rate-limit', 10)->block(10, function () use ($rateLimitMs): void {
                $lastCallAt = (int) Cache::get('birdeye:last_call_at', 0);
                $elapsedMs = (int) ((microtime(true) * 1000) - $lastCallAt);

                if ($lastCallAt > 0 && $elapsedMs < $rateLimitMs) {
                    usleep(($rateLimitMs - $elapsedMs) * 1000);
                }

                Cache::put('birdeye:last_call_at', (int) (microtime(true) * 1000), now()->addMinutes(10));
            });

            return;
        } catch (\Throwable) {
            //
        }

        $elapsedMs = (int) ((microtime(true) * 1000) - $this->lastCallAt);

        if ($this->lastCallAt > 0 && $elapsedMs < $rateLimitMs) {
            usleep(($rateLimitMs - $elapsedMs) * 1000);
        }

        $this->lastCallAt = (int) (microtime(true) * 1000);
    }
}
