<?php

namespace App\Models;

use App\Helpers\ImageHelper;
use App\Support\CatalogCache;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
        'seo_title',
        'description',
        'price',
        'discount_price',
        'currency',
        'region',
        'address',
        'city',
        'area',
        'land_area',
        'rooms',
        'floor',
        'total_floors',
        'type',
        'status',
        'amenities',
        'is_featured',
        'published_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'area' => 'decimal:2',
        'land_area' => 'decimal:2',
        'amenities' => 'array',
        'is_featured' => 'boolean',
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

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function mainImage(): HasOne
    {
        return $this->hasOne(PropertyImage::class)->where('is_main', true)->orderBy('sort_order');
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(PropertyGroup::class, 'property_group_property')->withTimestamps();
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(120);
    }

    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price, 0, '.', ' ').' '.$this->currency;
    }

    public static function generateSeoTitle(array|self $property): string
    {
        $type = is_array($property) ? ($property['type'] ?? '') : ($property->type ?? '');
        $rooms = is_array($property) ? ($property['rooms'] ?? null) : $property->rooms;
        $area = is_array($property) ? ($property['area'] ?? null) : $property->area;
        $city = is_array($property) ? ($property['city'] ?? '') : ($property->city ?? '');
        $region = is_array($property) ? ($property['region'] ?? '') : ($property->region ?? '');
        $address = is_array($property) ? ($property['address'] ?? '') : ($property->address ?? '');
        $status = is_array($property) ? ($property['status'] ?? '') : ($property->status ?? '');

        $action = 'Купить';
        $subject = self::seoSubject($type, $rooms, $area);
        $location = self::seoLocation($city, $region, $address);

        $title = trim($action.' '.$subject);
        if ($location !== '') {
            $title .= ' в '.$location;
        }

        return $title;
    }

    public function getSeoTitleAttribute(): string
    {
        $manual = trim((string) ($this->attributes['seo_title'] ?? ''));
        if ($manual !== '') {
            return $manual;
        }

        return self::generateSeoTitle($this);
    }

    private static function seoSubject(string $type, mixed $rooms, mixed $area): string
    {
        $areaValue = is_numeric($area) ? (float) $area : null;
        $areaText = $areaValue !== null ? rtrim(rtrim(number_format($areaValue, 1, '.', ''), '0'), '.').' м²' : '';
        $roomsInt = is_numeric($rooms) ? (int) $rooms : null;

        return match ($type) {
            'Квартира' => trim((($roomsInt === 0) ? 'студия' : self::roomsLabel($rooms).' квартира').($areaText !== '' ? ' '.$areaText : '')),
            'Апартаменты' => trim((($roomsInt === 0) ? 'студия-апартаменты' : self::roomsLabel($rooms).' апартаменты').($areaText !== '' ? ' '.$areaText : '')),
            'Дом' => trim('дом'.($areaText !== '' ? ' '.$areaText : '')),
            'Таунхаус' => trim('таунхаус'.($areaText !== '' ? ' '.$areaText : '')),
            'Коммерческая' => trim('коммерческая недвижимость'.($areaText !== '' ? ' '.$areaText : '')),
            'Земельный участок' => trim('земельный участок'.($areaText !== '' ? ' '.$areaText : '')),
            'Гараж/паркинг' => trim('гараж/паркинг'.($areaText !== '' ? ' '.$areaText : '')),
            default => trim(($type !== '' ? mb_strtolower($type) : 'объект недвижимости').($areaText !== '' ? ' '.$areaText : '')),
        };
    }

    private static function roomsLabel(mixed $rooms): string
    {
        if (! is_numeric($rooms)) {
            return '';
        }

        $count = (int) $rooms;
        if ($count <= 0) {
            return '';
        }

        $mod10 = $count % 10;
        $mod100 = $count % 100;
        if ($mod10 === 1 && $mod100 !== 11) {
            $suffix = 'комнатная';
        } elseif ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            $suffix = 'комнатная';
        } else {
            $suffix = 'комнатная';
        }

        return $count.'-'.$suffix;
    }

    private static function seoLocation(string $city, string $region, string $address): string
    {
        $parts = [];
        $city = trim($city);
        $region = trim($region);
        $address = trim($address);

        $locality = $city !== '' ? $city : $region;
        if ($locality !== '') {
            $parts[] = $locality;
        }

        $street = self::streetFromAddress($address, $city);
        if ($street !== '') {
            $parts[] = $street;
        } elseif ($city !== '' && $region !== '' && mb_strtolower($city) !== mb_strtolower($region)) {
            $parts[] = $region;
        }

        return implode(', ', array_values(array_unique(array_filter($parts))));
    }

    private static function streetFromAddress(string $address, string $city): string
    {
        $address = trim(preg_replace('/\s+/', ' ', $address) ?? '');
        $city = trim($city);
        if ($address === '') {
            return '';
        }

        if ($city !== '') {
            $pattern = '/^'.preg_quote($city, '/').'[\s,]+/iu';
            $address = trim((string) preg_replace($pattern, '', $address));
        }

        $address = trim(preg_replace('/^(Россия|РФ)[\s,]+/iu', '', $address) ?? '');
        $address = preg_replace('/,\s*(?:д\.?|дом|кв\.?|квартира|корп\.?|корпус)\s*[^,]+$/iu', '', $address) ?? $address;
        $address = preg_replace('/\s+(?:д\.?|дом|кв\.?|квартира|корп\.?|корпус)\s*\S+$/iu', '', $address) ?? $address;

        return trim($address, ' ,');
    }

    public function toArray(): array
    {
        $data = parent::toArray();

        $images = $this->relationLoaded('images')
            ? $this->images->map(fn (PropertyImage $img) => $img->toArray())->values()->all()
            : [];
        $main = $images[0] ?? null;
        foreach ($images as $img) {
            if (! empty($img['is_main'])) {
                $main = $img;
                break;
            }
        }

        $data['images'] = $images;
        $data['image'] = $main['image'] ?? null;
        $data['thumbnail'] = $main['thumbnail'] ?? $data['image'];
        $data['preview'] = $main['preview'] ?? $data['image'];
        $data['listing_number'] = $this->id ? ((int) $this->id * 11) : null;
        $data['image_settings'] = [
            'width' => (int) ($main['width'] ?? 1200),
            'height' => (int) ($main['height'] ?? 800),
            'object_position' => (string) ($main['object_position'] ?? '50% 50%'),
            'frame_x' => isset($main['frame_x']) ? (float) $main['frame_x'] : null,
            'frame_y' => isset($main['frame_y']) ? (float) $main['frame_y'] : null,
            'frame_w' => isset($main['frame_w']) ? (float) $main['frame_w'] : null,
            'frame_h' => isset($main['frame_h']) ? (float) $main['frame_h'] : null,
        ];
        $data['seo_title'] = $this->seo_title;

        return $data;
    }

    public function getMainImageAttribute(): string
    {
        $main = $this->relationLoaded('images') ? $this->images->firstWhere('is_main', true) ?? $this->images->first() : $this->images()->orderByDesc('is_main')->orderBy('sort_order')->first();
        $path = $main?->image;
        return ImageHelper::normalize($path) ?? 'https://via.placeholder.com/800x600/4F46E5/FFFFFF?text=No+Image';
    }

    public function getAllImagesAttribute(): array
    {
        $images = $this->relationLoaded('images') ? $this->images : $this->images()->orderBy('sort_order')->get();
        return $images->map(fn (PropertyImage $img) => $img->toArray())->values()->all();
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'Опубликован');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeOfStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}
