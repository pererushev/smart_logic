<?php

namespace Tests\Feature\Integration;

use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_notification_is_delivered_end_to_end(): void
    {
        $response = $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'Ваш код: 1234',
            'subscriber_ids' => ['user-100', 'user-101'],
            'idempotency_key' => 'bulk-001',
        ]);

        $response->assertAccepted()
            ->assertJsonPath('duplicate', false)
            ->assertJsonCount(2, 'notification_ids');

        $this->assertDatabaseCount('notifications', 2);

        $notification = Notification::query()->where('subscriber_id', 'user-100')->firstOrFail();
        $this->assertSame(NotificationStatus::Delivered, $notification->status);
        $this->assertNotNull($notification->provider_message_id);
        $this->assertNotNull($notification->delivered_at);
    }

    public function test_invalid_subscriber_is_discarded(): void
    {
        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'email',
            'priority' => 'marketing',
            'message' => 'Акция недели',
            'subscriber_ids' => ['invalid-user'],
            'idempotency_key' => 'bulk-invalid',
        ])->assertAccepted();

        $notification = Notification::query()->where('subscriber_id', 'invalid-user')->firstOrFail();
        $this->assertSame(NotificationStatus::Discarded, $notification->status);
        $this->assertStringContainsString('Invalid email', $notification->error_message ?? '');
    }

    public function test_idempotent_request_does_not_create_duplicates(): void
    {
        $payload = [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'Код доступа',
            'subscriber_ids' => ['user-1'],
            'idempotency_key' => 'same-key',
        ];

        $first = $this->postJson('/api/v1/notifications/bulk', $payload);
        $second = $this->postJson('/api/v1/notifications/bulk', $payload);

        $first->assertAccepted();
        $second->assertOk()->assertJsonPath('duplicate', true);

        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(
            $first->json('bulk_dispatch_id'),
            $second->json('bulk_dispatch_id'),
        );
    }

    public function test_exactly_once_processing_skips_already_delivered_notification(): void
    {
        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'Тест',
            'subscriber_ids' => ['user-once'],
            'idempotency_key' => 'once-key',
        ])->assertAccepted();

        $notification = Notification::query()->where('subscriber_id', 'user-once')->firstOrFail();
        $attemptsBefore = $notification->attempts;

        $job = new SendNotificationJob($notification->id);
        $job->handle(app(\App\Services\NotificationSender::class));

        $notification->refresh();
        $this->assertSame($attemptsBefore, $notification->attempts);
        $this->assertSame(NotificationStatus::Delivered, $notification->status);
    }

    public function test_transactional_notifications_use_high_priority_queue(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'Срочно',
            'subscriber_ids' => ['user-priority'],
            'idempotency_key' => 'priority-high',
        ])->assertAccepted();

        Queue::assertPushed(SendNotificationJob::class, function (SendNotificationJob $job): bool {
            return $job->queue === 'notifications.high';
        });
    }

    public function test_marketing_notifications_use_normal_priority_queue(): void
    {
        Queue::fake();

        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'email',
            'priority' => 'marketing',
            'message' => 'Рассылка',
            'subscriber_ids' => ['user-marketing'],
            'idempotency_key' => 'priority-normal',
        ])->assertAccepted();

        Queue::assertPushed(SendNotificationJob::class, function (SendNotificationJob $job): bool {
            return $job->queue === 'notifications.normal';
        });
    }

    public function test_subscriber_can_fetch_notification_history(): void
    {
        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => 'sms',
            'priority' => 'transactional',
            'message' => 'История',
            'subscriber_ids' => ['subscriber-42'],
            'idempotency_key' => 'history-key',
        ])->assertAccepted();

        $response = $this->getJson('/api/v1/subscribers/subscriber-42/notifications');

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.subscriber_id', 'subscriber-42')
            ->assertJsonPath('0.status', 'delivered');
    }
}
