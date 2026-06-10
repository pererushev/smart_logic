<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkNotificationRequest;
use App\Services\NotificationDispatchService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Notifications')]
class BulkNotificationController extends Controller
{
    public function __construct(
        private readonly NotificationDispatchService $dispatchService,
    ) {
    }

    #[OA\Post(
        path: '/api/v1/notifications/bulk',
        summary: 'Запуск массовой рассылки уведомлений',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['channel', 'priority', 'message', 'subscriber_ids', 'idempotency_key'],
                properties: [
                    new OA\Property(property: 'channel', type: 'string', enum: ['sms', 'email']),
                    new OA\Property(property: 'priority', type: 'string', enum: ['transactional', 'marketing']),
                    new OA\Property(property: 'message', type: 'string', example: 'Ваш код доступа: 1234'),
                    new OA\Property(
                        property: 'subscriber_ids',
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                        example: ['user-1', 'user-2'],
                    ),
                    new OA\Property(property: 'idempotency_key', type: 'string', example: 'req-abc-123'),
                ],
            ),
        ),
        tags: ['Notifications'],
        responses: [
            new OA\Response(
                response: 202,
                description: 'Рассылка принята в обработку',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'bulk_dispatch_id', type: 'string', format: 'uuid'),
                        new OA\Property(property: 'notification_ids', type: 'array', items: new OA\Items(type: 'string', format: 'uuid')),
                        new OA\Property(property: 'duplicate', type: 'boolean'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Ошибка валидации'),
        ],
    )]
    public function store(BulkNotificationRequest $request): JsonResponse
    {
        $result = $this->dispatchService->dispatchBulk(
            idempotencyKey: $request->validated('idempotency_key'),
            channel: NotificationChannel::from($request->validated('channel')),
            priority: NotificationPriority::from($request->validated('priority')),
            message: $request->validated('message'),
            subscriberIds: $request->validated('subscriber_ids'),
        );

        return response()->json($result, $result['duplicate'] ? 200 : 202);
    }
}
