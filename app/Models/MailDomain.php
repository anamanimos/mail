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
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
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
