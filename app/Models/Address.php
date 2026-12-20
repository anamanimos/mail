<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Address extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'local_part',
        'domain',
        'label',
        'permanent',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'permanent' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderByDesc('received_at');
    }

    public function getFullAddressAttribute(): string
    {
        return "{$this->local_part}@{$this->domain}";
    }

    public function isExpired(): bool
    {
        if ($this->permanent) {
            return false;
        }

        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
