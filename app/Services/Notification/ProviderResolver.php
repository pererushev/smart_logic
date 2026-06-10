<?php

namespace App\Services\Notification;

use App\Contracts\NotificationProviderInterface;
use App\Enums\NotificationChannel;
use InvalidArgumentException;

class ProviderResolver
{
    public function __construct(
        private readonly MockSmsProvider $smsProvider,
        private readonly MockEmailProvider $emailProvider,
    ) {
    }

    public function resolve(NotificationChannel $channel): NotificationProviderInterface
    {
        return match ($channel) {
            NotificationChannel::Sms => $this->smsProvider,
            NotificationChannel::Email => $this->emailProvider,
            default => throw new InvalidArgumentException("Unsupported channel: {$channel->value}"),
        };
    }
}
