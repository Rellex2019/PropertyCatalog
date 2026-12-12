<?php

namespace Database\Factories;

use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        $types = ['Квартира', 'Апартаменты', 'Дом', 'Таунхаус', 'Коммерческая', 'Земельный участок', 'Гараж/паркинг'];
        $statuses = ['Опубликован', 'Скрыт'];
        $cities = ['Москва', 'Санкт-Петербург', 'Сочи', 'Казань', 'Екатеринбург', 'Крым'];
        $regions = config('regions_ru', ['Москва', 'Московская область', 'Краснодарский край']);
        $streets = ['Центральная', 'Лесная', 'Морская', 'Садовая', 'Новая', 'Солнечная'];
        $amenities = ['Балкон', 'Лифт', 'Паркинг', 'Охрана', 'Детская площадка', 'Терраса', 'Панорама', 'Камин', 'Wi-Fi', 'Кондиционер'];

        $price = random_int(5000000, 100000000);
        $hasDiscount = random_int(1, 100) <= 25;
        $discountPrice = $hasDiscount ? (int) round($price * (random_int(75, 95) / 100)) : null;
        $rooms = random_int(0, 5);
        $pickAmenities = collect($amenities)->shuffle()->take(random_int(2, 6))->values()->all();
        $type = $types[array_rand($types)];
        $status = $statuses[array_rand($statuses)];
        $city = $cities[array_rand($cities)];
        $region = $regions[array_rand($regions)];
        $street = $streets[array_rand($streets)];
        $n = random_int(1, 200);

        $titleType = mb_strtolower($type);
        $title = ucfirst($titleType) . " {$rooms}-комн., {$street} ул., {$n}";

        return [
            'title' => $title,
            'description' => "Объект в городе {$city}. Удобное расположение, развитая инфраструктура, подходит для комфортной жизни.",
            'price' => $price,
            'discount_price' => $discountPrice,
            'currency' => '₽',
            'address' => "ул. {$street}, {$n}",
            'region' => $region,
            'city' => $city,
            'area' => random_int(30, 300),
            'land_area' => random_int(1, 100) <= 30 ? random_int(2, 30) : null,
            'rooms' => $rooms,
            'floor' => random_int(1, 25),
            'total_floors' => random_int(5, 30),
            'type' => $type,
            'status' => $status,
            'amenities' => $pickAmenities,
            'is_featured' => random_int(1, 100) <= 30,
            'published_at' => now()->subDays(random_int(0, 30)),
        ];
    }
}
