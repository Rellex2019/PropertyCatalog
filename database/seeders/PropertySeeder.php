<?php

namespace Database\Seeders;

use App\Helpers\ImageHelper;
use App\Models\Property;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PropertySeeder extends Seeder
{
    public function run(): void
    {
        if (Property::query()->exists()) {
            return;
        }

        Property::factory(30)->create();

        Property::create([
            'title' => 'Современная квартира в центре',
            'slug' => Str::slug('Современная квартира в центре'),
            'description' => "Просторная трехкомнатная квартира в центре города. Отличная транспортная доступность, развитая инфраструктура. В шаге метро, школы, парки, магазины.",
            'price' => 25000000,
            'currency' => '₽',
            'address' => 'ул. Тверская, 15',
            'city' => 'Москва',
            'region' => 'Москва',
            'area' => 85.5,
            'rooms' => 3,
            'floor' => 7,
            'total_floors' => 12,
            'type' => 'Квартира',
            'status' => 'Опубликован',
            'amenities' => ['Балкон', 'Лифт', 'Паркинг', 'Охрана', 'Wi-Fi'],
            'is_featured' => true,
            'published_at' => now(),
        ]);

        Property::create([
            'title' => 'Уютный дом с садом в Подмосковье',
            'slug' => Str::slug('Уютный дом с садом в Подмосковье'),
            'description' => "Двухэтажный дом с большим участком и зрелым садом. Отдельный гараж для двух авто. Тихое место, чистый воздух.",
            'price' => 45000000,
            'currency' => '₽',
            'address' => 'ул. Лесная, 7',
            'city' => 'Московская область',
            'region' => 'Московская область',
            'area' => 180.0,
            'land_area' => 12.0,
            'rooms' => 5,
            'floor' => 1,
            'total_floors' => 2,
            'type' => 'Дом',
            'status' => 'Опубликован',
            'amenities' => ['Балкон', 'Охрана', 'Детская площадка', 'Камин', 'Терраса'],
            'is_featured' => false,
            'published_at' => now(),
        ]);

        Property::create([
            'title' => 'Студия в новостройке',
            'slug' => Str::slug('Студия в новостройке'),
            'description' => "Светлая студия в современном жилом комплексе. В шаговой доступности метро, магазины, кафе.",
            'price' => 12000000,
            'currency' => '₽',
            'address' => 'ул. Новослободская, 45',
            'city' => 'Москва',
            'region' => 'Москва',
            'area' => 35.0,
            'rooms' => 0,
            'floor' => 5,
            'total_floors' => 16,
            'type' => 'Квартира',
            'status' => 'Опубликован',
            'amenities' => ['Лифт', 'Паркинг', 'Wi-Fi', 'Кондиционер'],
            'is_featured' => false,
            'published_at' => now(),
        ]);
    }
}
