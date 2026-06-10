<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasUuids;

    protected $fillable = [
        'bulk_dispatch_id',
        'subscriber_id',
        'channel',
        'priority',
        'message',
        'status',
        'provider_message_id',
        'error_message',
        'attempts',
        'sent_at',
        'delivered_at',
        'discarded_at',
    ];

    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'priority' => NotificationPriority::class,
            'status' => NotificationStatus::class,
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'discarded_at' => 'datetime',
        ];
    }

    public function bulkDispatch(): BelongsTo
    {
        return $this->belongsTo(BulkDispatch::class);
    }

    public function markSent(string $providerMessageId): void
    {
        $this->update([
            'status' => NotificationStatus::Sent,
            'provider_message_id' => $providerMessageId,
            'sent_at' => now(),
        ]);
    }

    public function markDelivered(): void
    {
        $this->update([
            'status' => NotificationStatus::Delivered,
            'delivered_at' => now(),
        ]);
    }

    public function markDiscarded(string $errorMessage): void
    {
        $this->update([
            'status' => NotificationStatus::Discarded,
            'error_message' => $errorMessage,
            'discarded_at' => now(),
        ]);
    }
}
