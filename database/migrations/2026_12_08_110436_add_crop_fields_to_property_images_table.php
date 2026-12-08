<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('property_images', 'frame_x')) {
            Schema::table('property_images', function (Blueprint $table) {
                $table->decimal('frame_x', 8, 4)->nullable()->after('object_position');
            });
        }
        if (!Schema::hasColumn('property_images', 'frame_y')) {
            Schema::table('property_images', function (Blueprint $table) {
                $table->decimal('frame_y', 8, 4)->nullable()->after('frame_x');
            });
        }
        if (!Schema::hasColumn('property_images', 'frame_w')) {
            Schema::table('property_images', function (Blueprint $table) {
                $table->decimal('frame_w', 8, 4)->nullable()->after('frame_y');
            });
        }
        if (!Schema::hasColumn('property_images', 'frame_h')) {
            Schema::table('property_images', function (Blueprint $table) {
                $table->decimal('frame_h', 8, 4)->nullable()->after('frame_w');
            });
        }
    }

    public function down(): void
    {
        $cols = array_values(array_filter(['frame_x','frame_y','frame_w','frame_h'], fn($c) => Schema::hasColumn('property_images', $c)));
        if ($cols) {
            Schema::table('property_images', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }
};
