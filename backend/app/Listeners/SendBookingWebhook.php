<?php

namespace App\Listeners;

use App\Events\BookingCreated;
use App\Services\WebhookService;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendBookingWebhook
{
    public function __construct(private readonly WebhookService $webhooks)
    {
    }

    public function handle(BookingCreated $event): void
    {
        try {
            $this->webhooks->sendBookingCreated($event->booking);
        } catch (Throwable $exception) {
            Log::error('Webhook listener failed without cancelling booking', [
                'booking_id' => $event->booking->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
