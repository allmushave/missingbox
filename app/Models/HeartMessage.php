<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'event_id',
    'sender_device_id',
    'recipient_device_id',
    'message_text',
    'kind',
    'status',
    'delivered_at',
    'read_at',
])]
class HeartMessage extends Model
{
    public const KIND_MISSING = 'missing';

    public const KIND_POWER_MISSING = 'power_missing';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_READ = 'read';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function senderDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'sender_device_id');
    }

    public function recipientDevice(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'recipient_device_id');
    }
}
