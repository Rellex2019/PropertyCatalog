<?php

namespace App\Console\Commands;

use App\Helpers\ImageHelper;
use App\Helpers\ImageVariantHelper;
use App\Models\PropertyImage;
use Illuminate\Console\Command;

class GeneratePropertyImageVariants extends Command
{
    protected $signature = 'images:generate-variants
        {--id=* : Process only specific property_images.id}
        {--property=* : Process only images for specific property_id}
        {--force : Process even if thumbnail/preview already exist}
        {--dry-run : Show what would be changed without writing files/DB}';

    protected $description = 'Optimize property images and generate thumbnail/preview for property_images';

    public function handle(): int
    {
        $ids = collect((array) $this->option('id'))->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (int) $v)->values();
        $propertyIds = collect((array) $this->option('property'))->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (int) $v)->values();
        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');

        $query = PropertyImage::query()->whereNotNull('image')->orderBy('id');
        if ($ids->isNotEmpty()) {
            $query->whereIn('id', $ids->all());
        }
        if ($propertyIds->isNotEmpty()) {
            $query->whereIn('property_id', $propertyIds->all());
        }
        if (! $force) {
            $query->where(function ($q) {
                $q->whereNull('thumbnail')->orWhere('thumbnail', '')->orWhereNull('preview')->orWhere('preview', '');
            });
        }

        $total = (clone $query)->count();
        if ($total === 0) {
            $this->info('Nothing to process.');
            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[dry-run] ' : '') . "To process: {$total}");

        $updated = 0;
        $skipped = 0;
        $errors = 0;

        $query->each(function (PropertyImage $img) use (&$updated, &$skipped, &$errors, $dryRun, $force) {
            try {
                if ($dryRun) {
                    $updated++;
                    $missing = [];
                    if (empty($img->thumbnail)) $missing[] = 'thumbnail';
                    if (empty($img->preview)) $missing[] = 'preview';
                    $suffix = $missing ? (' missing=' . implode(',', $missing)) : ($force ? ' force' : '');
                    $this->line("would #{$img->id} property={$img->property_id} image={$img->image}{$suffix}");
                    return true;
                }

                $result = ImageVariantHelper::processStoredImage($img->image);
                $newImage = ImageHelper::getStorageUrl((string) ($result['image'] ?? $img->image));
                $newThumb = ! empty($result['thumbnail']) ? ImageHelper::getStorageUrl((string) $result['thumbnail']) : $img->thumbnail;
                $newPreview = ! empty($result['preview']) ? ImageHelper::getStorageUrl((string) $result['preview']) : $img->preview;

                $changed = ($newImage !== $img->image) || ($newThumb !== $img->thumbnail) || ($newPreview !== $img->preview);
                if (! $changed) {
                    $skipped++;
                    $this->line("skip  #{$img->id} property={$img->property_id}");
                    return true;
                }

                $img->update([
                    'image' => $newImage,
                    'thumbnail' => $newThumb,
                    'preview' => $newPreview,
                ]);
                $updated++;
                $this->line("ok    #{$img->id} property={$img->property_id}");
            } catch (\Throwable $e) {
                $errors++;
                $this->warn("err   #{$img->id} property={$img->property_id}: {$e->getMessage()}");
            }

            return true;
        });

        $this->info("Done. updated={$updated}, skipped={$skipped}, errors={$errors}" . ($dryRun ? ' (dry-run)' : ''));

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
