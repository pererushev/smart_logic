<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkNotificationValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_errors_for_invalid_payload(): void
    {
        $response = $this->postJson('/api/v1/notifications/bulk', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'channel',
                'priority',
                'message',
                'subscriber_ids',
                'idempotency_key',
            ]);
    }
}
