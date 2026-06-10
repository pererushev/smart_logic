<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Subscribers')]
class SubscriberNotificationController extends Controller
{
    #[OA\Get(
        path: '/api/v1/subscribers/{subscriberId}/notifications',
        summary: 'История и статусы уведомлений подписчика',
        tags: ['Subscribers'],
        parameters: [
            new OA\Parameter(
                name: 'subscriberId',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string'),
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', enum: ['queued', 'sent', 'delivered', 'discarded']),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список уведомлений',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/Notification'),
                ),
            ),
        ],
    )]
    public function index(string $subscriberId): AnonymousResourceCollection
    {
        $query = Notification::query()
            ->where('subscriber_id', $subscriberId)
            ->orderByDesc('created_at');

        if (request()->filled('status')) {
            $query->where('status', request('status'));
        }

        return NotificationResource::collection($query->get());
    }
}
