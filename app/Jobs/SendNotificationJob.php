<?php

namespace App\Jobs;

use App\Services\NotificationSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendNotificationJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [5, 15, 30, 60, 120];

    public function __construct(
        public readonly string $notificationId,
    ) {
    }

    public function handle(NotificationSender $sender): void
    {
        $sender->send($this->notificationId);
    }

    public function failed(?Throwable $exception): void
    {
        // Permanent failures are handled in handle(); this covers exhausted retries.
    }
}
