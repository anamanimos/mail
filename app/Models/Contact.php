<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'email',
        'name',
        'organization',
        'position',
        'phone',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ContactCategory::class, 'contact_contact_category')
            ->orderBy('name');
    }

    /**
     * Build template placeholder replacements for this contact.
     *
     * @return array<string, string>
     */
    public function templateVariables(): array
    {
        return [
            '{{nama}}' => (string) ($this->name ?: ''),
            '{{organisasi}}' => (string) ($this->organization ?: ''),
            '{{email}}' => (string) $this->email,
            '{{jabatan}}' => (string) ($this->position ?: ''),
            '{{telepon}}' => (string) ($this->phone ?: ''),
            '{{tanggal}}' => now()->timezone('Asia/Jakarta')->format('d M Y'),
        ];
    }
}
