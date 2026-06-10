<?php

namespace App\Contracts;

use App\Models\Notification;

interface NotificationProviderInterface
{
    public function send(Notification $notification): ProviderSendResult;
}
