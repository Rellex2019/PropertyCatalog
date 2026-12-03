<?php

namespace App\Console\Commands;

use App\Models\Property;
use Illuminate\Console\Command;

class GeneratePropertySeoTitles extends Command
{
    protected $signature = 'properties:generate-seo {--force : Перезаписать существующие SEO-заголовки}';

    protected $description = 'Сгенерировать SEO-заголовки для объектов без seo_title';

    public function handle(): int
    {
        $query = Property::query();
        if (! $this->option('force')) {
            $query->where(function ($q) {
                $q->whereNull('seo_title')->orWhere('seo_title', '');
            });
        }

        $count = 0;
        $query->orderBy('id')->chunkById(100, function ($properties) use (&$count) {
            foreach ($properties as $property) {
                $seoTitle = Property::generateSeoTitle($property);
                $property->forceFill(['seo_title' => $seoTitle])->saveQuietly();
                $count++;
            }
        });

        $this->info("SEO-заголовки обновлены: {$count}");

        return self::SUCCESS;
    }
}
