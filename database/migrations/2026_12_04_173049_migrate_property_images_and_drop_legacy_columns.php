<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('property_images') && Schema::hasTable('properties')) {
            $now = now();
            DB::table('properties')->orderBy('id')->chunkById(100, function ($properties) use ($now): void {
                foreach ($properties as $property) {
                    $rows = [];
                    $main = is_string($property->image ?? null) && $property->image !== '' ? $property->image : null;
                    if ($main) {
                        $rows[] = [
                            'property_id' => $property->id,
                            'image' => $main,
                            'thumbnail' => $property->thumbnail ?? null,
                            'preview' => $property->preview ?? null,
                            'sort_order' => 0,
                            'width' => 1200,
                            'height' => 800,
                            'object_position' => '50% 50%',
                            'is_main' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    $images = [];
                    if (! empty($property->images)) {
                        $decoded = json_decode((string) $property->images, true);
                        if (is_array($decoded)) {
                            $images = $decoded;
                        }
                    }

                    $order = $main ? 1 : 0;
                    foreach ($images as $img) {
                        if (! is_string($img) || $img === '' || $img === $main) {
                            continue;
                        }
                        $rows[] = [
                            'property_id' => $property->id,
                            'image' => $img,
                            'thumbnail' => null,
                            'preview' => null,
                            'sort_order' => $order++,
                            'width' => 1200,
                            'height' => 800,
                            'object_position' => '50% 50%',
                            'is_main' => $main === null && $order === 1,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if (! empty($rows)) {
                        $existing = DB::table('property_images')->where('property_id', $property->id)->exists();
                        if (! $existing) {
                            DB::table('property_images')->insert($rows);
                        }
                    }
                }
            });
        }

        Schema::table('properties', function (Blueprint $table) {
            if (Schema::hasColumn('properties', 'preview')) {
                $table->dropColumn('preview');
            }
            if (Schema::hasColumn('properties', 'thumbnail')) {
                $table->dropColumn('thumbnail');
            }
            if (Schema::hasColumn('properties', 'images')) {
                $table->dropColumn('images');
            }
            if (Schema::hasColumn('properties', 'image')) {
                $table->dropColumn('image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (! Schema::hasColumn('properties', 'image')) {
                $table->string('image')->nullable();
            }
            if (! Schema::hasColumn('properties', 'thumbnail')) {
                $table->string('thumbnail')->nullable();
            }
            if (! Schema::hasColumn('properties', 'preview')) {
                $table->string('preview')->nullable();
            }
            if (! Schema::hasColumn('properties', 'images')) {
                $table->json('images')->nullable();
            }
        });
    }
};
