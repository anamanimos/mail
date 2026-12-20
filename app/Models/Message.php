<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use HasFactory, SoftDeletes;

    public const DIRECTION_INBOUND = 'inbound';

    public const DIRECTION_OUTBOUND = 'outbound';

    public const DIRECTION_DRAFT = 'draft';

    protected $fillable = [
        'address_id',
        'direction',
        'idempotency_key',
        'message_id',
        'provider_message_id',
        'provider',
        'provider_error',
        'from_addr',
        'to_addr',
        'subject',
        'received_at',
        'sent_at',
        'text_body',
        'html_body',
        'raw_size',
        'is_read',
        'detected_otp',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'sent_at' => 'datetime',
            'raw_size' => 'integer',
            'is_read' => 'boolean',
        ];
    }

    public function isOutbound(): bool
    {
        return $this->direction === self::DIRECTION_OUTBOUND;
    }

    public function isDraft(): bool
    {
        return $this->direction === self::DIRECTION_DRAFT;
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }
}
