<?php

namespace App\Models;

use App\Helpers\ImageHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'image',
        'thumbnail',
        'preview',
        'sort_order',
        'width',
        'height',
        'object_position',
        'frame_x',
        'frame_y',
        'frame_w',
        'frame_h',
        'is_main',
    ];

    protected $casts = [
        'is_main' => 'boolean',
        'sort_order' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'frame_x' => 'float',
        'frame_y' => 'float',
        'frame_w' => 'float',
        'frame_h' => 'float',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        $data['image'] = ImageHelper::normalize($this->image);
        $data['thumbnail'] = ImageHelper::normalize($this->thumbnail) ?: $data['image'];
        $data['preview'] = ImageHelper::normalize($this->preview) ?: $data['image'];
        $data['width'] = (int) ($this->width ?: 1200);
        $data['height'] = (int) ($this->height ?: 800);
        $data['object_position'] = is_string($this->object_position) && $this->object_position !== '' ? $this->object_position : '50% 50%';
        $data['frame_x'] = $this->frame_x !== null ? (float) $this->frame_x : null;
        $data['frame_y'] = $this->frame_y !== null ? (float) $this->frame_y : null;
        $data['frame_w'] = $this->frame_w !== null ? (float) $this->frame_w : null;
        $data['frame_h'] = $this->frame_h !== null ? (float) $this->frame_h : null;
        return $data;
    }
}
