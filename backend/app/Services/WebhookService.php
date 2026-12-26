<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WebhookService
{
    public function sendBookingCreated(Booking $booking): WebhookLog
    {
        $booking->loadMissing('client');

        $payload = [
            'event' => 'booking.created',
            'data' => [
                'booking_id' => $booking->id,
                'client_name' => $booking->client->first_name,
                'client_phone' => $booking->client->phone,
                'admin_id' => $booking->admin_id,
                'date' => $booking->booking_date->toDateString(),
                'start_time' => substr((string) $booking->start_time, 0, 5),
                'end_time' => substr((string) $booking->end_time, 0, 5),
                'created_at' => $booking->created_at?->clone()->utc()->toIso8601String(),
            ],
        ];

        $url = config('slotly.webhook_url');

        if (! is_string($url) || trim($url) === '') {
            $log = WebhookLog::query()->create([
                'booking_id' => $booking->id,
                'event' => 'booking.created',
                'payload' => $payload,
                'response_status' => 200,
                'response_body' => json_encode(['simulated' => true, 'message' => 'WEBHOOK_URL не задан, использована локальная имитация.'], JSON_UNESCAPED_UNICODE),
                'status' => 'simulated',
            ]);

            Log::info('Webhook simulated', ['booking_id' => $booking->id, 'payload' => $payload]);

            return $log;
        }

        try {
            $response = Http::timeout((int) config('slotly.webhook_timeout'))
                ->acceptJson()
                ->asJson()
                ->post($url, $payload);

            $status = $response->successful() ? 'success' : 'failed';

            $log = WebhookLog::query()->create([
                'booking_id' => $booking->id,
                'event' => 'booking.created',
                'payload' => $payload,
                'response_status' => $response->status(),
                'response_body' => mb_substr($response->body(), 0, 5000),
                'status' => $status,
            ]);

            Log::info('Webhook delivered', [
                'booking_id' => $booking->id,
                'url' => $url,
                'response_status' => $response->status(),
                'status' => $status,
            ]);

            return $log;
        } catch (Throwable $exception) {
            $log = WebhookLog::query()->create([
                'booking_id' => $booking->id,
                'event' => 'booking.created',
                'payload' => $payload,
                'response_status' => null,
                'response_body' => $exception->getMessage(),
                'status' => 'failed',
            ]);

            Log::warning('Webhook failed', [
                'booking_id' => $booking->id,
                'url' => $url,
                'error' => $exception->getMessage(),
            ]);

            return $log;
        }
    }
}
