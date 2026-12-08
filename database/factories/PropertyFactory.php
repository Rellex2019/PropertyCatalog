<?php

namespace Database\Factories;

use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

class PropertyFactory extends Factory
{
    protected $model = Property::class;

    public function definition(): array
    {
        $types = ['Квартира', 'Студия', 'Апартаменты', 'Дом', 'Таунхаус', 'Коммерческая', 'Земельный участок'];
        $statuses = ['Продажа', 'Аренда'];
        $cities = ['Москва', 'Санкт-Петербург', 'Сочи', 'Краснодар', 'Екатеринбург', 'Крым'];
        $regions = config('regions_ru');

        $price = $this->faker->numberBetween(5000000, 100000000);

        return [
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraphs(3, true),
            'price' => $price,
            'currency' => '₽',
            'address' => $this->faker->streetAddress,
            'region' => $this->faker->randomElement($regions),
            'city' => $this->faker->randomElement($cities),
            'area' => $this->faker->numberBetween(30, 300),
            'rooms' => $this->faker->numberBetween(1, 5),
            'floor' => $this->faker->numberBetween(1, 25),
            'total_floors' => $this->faker->numberBetween(5, 30),
            'type' => $this->faker->randomElement($types),
            'status' => $this->faker->randomElement($statuses),
            'amenities' => $this->faker->randomElements([
                'Балкон', 'Лифт', 'Паркинг', 'Охрана', 'Детская площадка',
                'Консьерж', 'Бассейн', 'Терраса', 'Wi-Fi', 'Кондиционер',
            ], $this->faker->numberBetween(2, 6)),
            'is_featured' => $this->faker->boolean(30),
            'is_active' => true,
            'published_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
