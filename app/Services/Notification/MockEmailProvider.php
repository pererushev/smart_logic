<?php

namespace App\Services\Notification;

use App\Contracts\NotificationProviderInterface;
use App\Contracts\ProviderSendResult;
use App\Models\Notification;
use Illuminate\Support\Str;

class MockEmailProvider implements NotificationProviderInterface
{
    public function send(Notification $notification): ProviderSendResult
    {
        $subscriberId = $notification->subscriber_id;

        if (str_starts_with($subscriberId, 'invalid-')) {
            return ProviderSendResult::permanentFailure('Invalid email address');
        }

        if (str_starts_with($subscriberId, 'unavailable-')) {
            return ProviderSendResult::temporaryFailure('Email gateway temporarily unavailable');
        }

        if (str_starts_with($subscriberId, 'pending-')) {
            return ProviderSendResult::sent('email-'.Str::uuid());
        }

        return ProviderSendResult::delivered('email-'.Str::uuid());
    }
}
