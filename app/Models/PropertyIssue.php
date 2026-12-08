<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyIssue extends Model
{
    use HasFactory;

    public const SEVERITY_CRITICAL = 'critical';
    public const SEVERITY_WARNING = 'warning';

    protected $fillable = [
        'property_id',
        'code',
        'severity',
        'title',
        'message',
        'is_hide',
        'meta',
        'last_seen_at',
    ];

    protected $casts = [
        'is_hide' => 'boolean',
        'meta' => 'array',
        'last_seen_at' => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
