<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Notification Service API',
    description: 'Микросервис массовых SMS/Email уведомлений с приоритизацией и отслеживанием статусов.',
)]
#[OA\Server(url: 'http://localhost:8080', description: 'Local Docker')]
#[OA\Schema(
    schema: 'Notification',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'subscriber_id', type: 'string'),
        new OA\Property(property: 'channel', type: 'string', enum: ['sms', 'email']),
        new OA\Property(property: 'priority', type: 'string', enum: ['transactional', 'marketing']),
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'status', type: 'string', enum: ['queued', 'sent', 'delivered', 'discarded']),
        new OA\Property(property: 'provider_message_id', type: 'string', nullable: true),
        new OA\Property(property: 'error_message', type: 'string', nullable: true),
        new OA\Property(property: 'attempts', type: 'integer'),
        new OA\Property(property: 'sent_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'delivered_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'discarded_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
)]
class Schemas
{
}
