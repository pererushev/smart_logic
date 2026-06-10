<?php

namespace App\Services;

use App\Enums\NotificationStatus;
use App\Exceptions\ProviderTemporaryException;
use App\Models\Notification;
use App\Services\Notification\ProviderResolver;
use Illuminate\Support\Facades\DB;

class NotificationSender
{
    public function __construct(
        private readonly ProviderResolver $providerResolver,
    ) {
    }

    public function send(string $notificationId): void
    {
        $notification = DB::transaction(function () use ($notificationId): Notification {
            $notification = Notification::query()
                ->lockForUpdate()
                ->findOrFail($notificationId);

            if ($notification->status->isTerminal()) {
                return $notification;
            }

            if ($notification->status === NotificationStatus::Sent) {
                return $notification;
            }

            $notification->increment('attempts');

            return $notification->fresh();
        });

        if ($notification->status->isTerminal() || $notification->status === NotificationStatus::Sent) {
            return;
        }

        $provider = $this->providerResolver->resolve($notification->channel);
        $result = $provider->send($notification);

        if ($result->temporaryFailure) {
            throw new ProviderTemporaryException($result->errorMessage ?? 'Temporary provider failure');
        }

        if (! $result->success) {
            $notification->markDiscarded($result->errorMessage ?? 'Delivery failed');

            return;
        }

        $notification->markSent($result->providerMessageId ?? 'unknown');

        if ($result->delivered) {
            $notification->markDelivered();
        }
    }
}
