<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'address_id',
        'idempotency_key',
        'message_id',
        'from_addr',
        'subject',
        'received_at',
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
            'raw_size' => 'integer',
            'is_read' => 'boolean',
        ];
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
