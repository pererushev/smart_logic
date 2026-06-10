<?php

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\BulkDispatch;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
class NotificationDispatchService
{
    public function __construct(
        private readonly IdempotencyService $idempotencyService,
    ) {
    }

    /**
     * @param  list<string>  $subscriberIds
     * @return array{bulk_dispatch_id: string, notification_ids: list<string>, duplicate: bool}
     */
    public function dispatchBulk(
        string $idempotencyKey,
        NotificationChannel $channel,
        NotificationPriority $priority,
        string $message,
        array $subscriberIds,
    ): array {
        $existing = BulkDispatch::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing !== null) {
            return [
                'bulk_dispatch_id' => $existing->id,
                'notification_ids' => $existing->notifications()->pluck('id')->all(),
                'duplicate' => true,
            ];
        }

        return $this->idempotencyService->remember($idempotencyKey, function () use (
            $idempotencyKey,
            $channel,
            $priority,
            $message,
            $subscriberIds,
        ) {
            return DB::transaction(function () use (
                $idempotencyKey,
                $channel,
                $priority,
                $message,
                $subscriberIds,
            ) {
                $bulkDispatch = BulkDispatch::query()->create([
                    'idempotency_key' => $idempotencyKey,
                    'channel' => $channel,
                    'priority' => $priority,
                    'message' => $message,
                    'recipient_count' => count($subscriberIds),
                ]);

                $notificationIds = [];

                foreach ($subscriberIds as $subscriberId) {
                    $notification = Notification::query()->create([
                        'bulk_dispatch_id' => $bulkDispatch->id,
                        'subscriber_id' => $subscriberId,
                        'channel' => $channel,
                        'priority' => $priority,
                        'message' => $message,
                        'status' => NotificationStatus::Queued,
                    ]);

                    $notificationIds[] = $notification->id;

                    SendNotificationJob::dispatch($notification->id)
                        ->onQueue($priority->queueName());
                }

                return [
                    'bulk_dispatch_id' => $bulkDispatch->id,
                    'notification_ids' => $notificationIds,
                    'duplicate' => false,
                ];
            });
        });
    }
}
