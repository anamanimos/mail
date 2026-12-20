<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MailDomain extends Model
{
    use HasFactory;

    protected $fillable = [
        'domain',
        'is_active',
        'is_default',
        'notes',
        'resend_domain_id',
        'resend_status',
        'resend_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'resend_synced_at' => 'datetime',
        ];
    }

    public function isRegisteredInResend(): bool
    {
        return ! empty($this->resend_domain_id) || ! empty($this->resend_status);
    }

    public function canSendViaResend(): bool
    {
        return $this->is_active && strtolower((string) $this->resend_status) === 'verified';
    }

    public static function canDomainSend(string $domain): bool
    {
        $normalized = strtolower(trim($domain));
        if ($normalized === '') {
            return false;
        }

        $row = static::query()->where('domain', $normalized)->first();

        return $row !== null && $row->canSendViaResend();
    }

    /**
     * Return active domains ordered with default first, falling back to config('tempmail.mail_domain').
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function activeDomains()
    {
        return static::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('domain')
            ->get();
    }

    public static function defaultDomainName(): string
    {
        $row = static::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if ($row) {
            return $row->domain;
        }

        return strtolower(trim((string) config('tempmail.mail_domain', 'example.com')));
    }
}
