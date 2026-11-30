<?php

namespace App\Console\Commands;

use App\Helpers\ImageHelper;
use App\Helpers\ImageVariantHelper;
use App\Models\Property;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GeneratePropertyImageVariants extends Command
{
    protected $signature = 'images:generate-variants {--force : Перегенерировать существующие варианты}';

    protected $description = 'Создает thumbnail и preview для локальных изображений объектов';

    public function handle(): int
    {
        $updated = 0;

        Property::query()
            ->whereNotNull('image')
            ->orderBy('id')
            ->each(function (Property $property) use (&$updated) {
                if (! $this->option('force') && $property->thumbnail && $property->preview) {
                    return true;
                }

                try {
                    $variants = ImageVariantHelper::generate($property->image);
                } catch (\Throwable $exception) {
                    $this->warn("Объект {$property->id}: {$exception->getMessage()}");

                    return true;
                }

                if (! $variants['thumbnail'] && ! $variants['preview']) {
                    return true;
                }

                DB::table('properties')->where('id', $property->id)->update([
                    'thumbnail' => $variants['thumbnail']
                        ? ImageHelper::getStorageUrl($variants['thumbnail'])
                        : $property->thumbnail,
                    'preview' => $variants['preview']
                        ? ImageHelper::getStorageUrl($variants['preview'])
                        : $property->preview,
                ]);

                $updated++;

                return true;
            });

        $this->info("Обновлено объектов: {$updated}");

        return self::SUCCESS;
    }
}
