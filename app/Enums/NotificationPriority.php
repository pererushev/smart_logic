<?php

namespace App\Enums;

enum NotificationPriority: string
{
    case Transactional = 'transactional';
    case Marketing = 'marketing';

    public function queueName(): string
    {
        return match ($this) {
            self::Transactional => 'notifications.high',
            self::Marketing => 'notifications.normal',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
