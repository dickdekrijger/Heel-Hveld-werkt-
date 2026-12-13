<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Stuurt één event naar de Meta Conversions API (server-side). */
class SendMetaConversionEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $userData  E-mailadres alleen gehasht (SHA-256).
     */
    public function __construct(
        public string $event,
        public string $eventId,
        public array $params,
        public string $sourceUrl,
        public array $userData,
        public ?int $eventTime = null,
    ) {
        $this->eventTime ??= time();
    }

    public function handle(): void
    {
        $pixelId = config('hhw.meta.pixel_id');
        $token = config('hhw.meta.capi_token');

        if (! $pixelId || ! $token) {
            return;
        }

        $payload = [
            'data' => [[
                'event_name' => $this->event,
                'event_time' => $this->eventTime,
                'event_id' => $this->eventId,
                'event_source_url' => $this->sourceUrl,
                'action_source' => 'website',
                'user_data' => $this->userData,
                'custom_data' => $this->params,
            ]],
        ];

        if ($code = config('hhw.meta.test_event_code')) {
            $payload['test_event_code'] = $code;
        }

        $url = sprintf('https://graph.facebook.com/%s/%s/events', config('hhw.meta.graph_version'), $pixelId);
        $response = Http::timeout(10)->withQueryParameters(['access_token' => $token])->post($url, $payload);

        if ($response->failed()) {
            // Alleen status en foutmelding loggen: geen token en geen gebruikersgegevens.
            Log::warning('Meta Conversions API weigerde een event', [
                'event' => $this->event,
                'status' => $response->status(),
                'error' => $response->json('error.message'),
            ]);
            $response->throwIfServerError();
        }
    }
}
