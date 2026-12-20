<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'subject',
        'body',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Render a template string by replacing {{variabel}} placeholders.
     */
    public static function renderVariables(string $content, ?Contact $contact, string $email): string
    {
        $vars = $contact
            ? $contact->templateVariables()
            : [
                '{{nama}}' => '',
                '{{organisasi}}' => '',
                '{{email}}' => $email,
                '{{jabatan}}' => '',
                '{{telepon}}' => '',
                '{{tanggal}}' => now()->timezone('Asia/Jakarta')->format('d M Y'),
            ];

        return strtr($content, $vars);
    }
}
