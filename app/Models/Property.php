<?php

namespace App\Models;

use App\Helpers\ImageHelper;
use App\Support\CatalogCache;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

#[RouteKey('slug')]
class Property extends Model
{
    use HasFactory;
    use HasSlug;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'price',
        'currency',
        'address',
        'city',
        'area',
        'rooms',
        'floor',
        'total_floors',
        'type',
        'status',
        'image',
        'images',
        'thumbnail',
        'preview',
        'amenities',
        'is_featured',
        'is_active',
        'published_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'area' => 'decimal:2',
        'images' => 'array',
        'amenities' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(function (Property $property): void {
            CatalogCache::forgetProperty($property->slug);
            $originalSlug = $property->getOriginal('slug');
            if (is_string($originalSlug) && $originalSlug !== '' && $originalSlug !== $property->slug) {
                CatalogCache::forgetProperty($originalSlug);
            }
        });

        static::deleted(function (Property $property): void {
            CatalogCache::forgetProperty($property->slug);
        });
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(120);
    }

    // Аксессор для форматирования цены
    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price, 0, '.', ' ').' '.$this->currency;
    }

    public function toArray(): array
    {
        $data = parent::toArray();

        $data['image'] = ImageHelper::normalize($this->image);
        $data['images'] = array_values(array_filter(array_map(
            fn ($image) => ImageHelper::normalize(is_string($image) ? $image : null),
            $this->images ?? [],
        )));
        $data['thumbnail'] = ImageHelper::normalize($this->thumbnail) ?: ($data['image'] ?? null);
        $data['preview'] = ImageHelper::normalize($this->preview) ?: ($data['image'] ?? null);

        return $data;
    }

    // Аксессор для получения главного изображения
    public function getMainImageAttribute(): string
    {
        return ImageHelper::normalize($this->image)
            ?? 'https://via.placeholder.com/800x600/4F46E5/FFFFFF?text=No+Image';
    }

    // Аксессор для всех изображений
    public function getAllImagesAttribute(): array
    {
        $images = $this->images ?? [];

        if ($this->image) {
            array_unshift($images, $this->image);
        }

        return array_values(array_filter(array_map(
            fn ($image) => ImageHelper::normalize(is_string($image) ? $image : null),
            $images,
        )));
    }

    // Scope для активных объектов
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Scope для избранных
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    // Scope по типу
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Scope по статусу
    public function scopeOfStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}
