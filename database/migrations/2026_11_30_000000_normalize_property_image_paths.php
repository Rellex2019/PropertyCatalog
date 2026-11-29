<?php

use App\Helpers\ImageHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('properties')->orderBy('id')->get() as $property) {
            $images = json_decode((string) ($property->images ?? ''), true);

            $normalizedImages = is_array($images)
                ? array_values(array_filter(array_map(
                    fn ($image) => ImageHelper::normalize(is_string($image) ? $image : null),
                    $images,
                )))
                : [];

            DB::table('properties')
                ->where('id', $property->id)
                ->update([
                    'image' => ImageHelper::normalize($property->image ?? null),
                    'images' => json_encode($normalizedImages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
        }
    }

    public function down(): void {}
};
