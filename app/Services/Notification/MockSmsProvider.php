<?php

namespace App\Services\Notification;

use App\Contracts\NotificationProviderInterface;
use App\Contracts\ProviderSendResult;
use App\Models\Notification;
use Illuminate\Support\Str;

class MockSmsProvider implements NotificationProviderInterface
{
    public function send(Notification $notification): ProviderSendResult
    {
        $subscriberId = $notification->subscriber_id;

        if (str_starts_with($subscriberId, 'invalid-')) {
            return ProviderSendResult::permanentFailure('Invalid phone number');
        }

        if (str_starts_with($subscriberId, 'unavailable-')) {
            return ProviderSendResult::temporaryFailure('SMS gateway temporarily unavailable');
        }

        if (str_starts_with($subscriberId, 'pending-')) {
            return ProviderSendResult::sent('sms-'.Str::uuid());
        }

        return ProviderSendResult::delivered('sms-'.Str::uuid());
    }
}
