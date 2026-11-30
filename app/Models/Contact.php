<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kind',
    'user_id',
    'name',
    'email',
    'phone',
    'message',
    'source',
    'status',
    'consent',
    'consent_at',
    'privacy_version',
])]
class Contact extends Model
{
    public const KIND_ACCOUNT = 'account';

    public const KIND_LEAD = 'lead';

    public const STATUS_NEW = 'new';

    protected $casts = [
        'consent' => 'boolean',
        'consent_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
