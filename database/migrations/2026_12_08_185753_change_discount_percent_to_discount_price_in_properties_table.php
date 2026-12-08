<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('discount_price', 15, 2)->nullable()->after('price');
        });

        // Convert old percent-based discount to absolute discounted price.
        DB::table('properties')
            ->whereNotNull('discount_percent')
            ->where('discount_percent', '>', 0)
            ->where('discount_percent', '<', 100)
            ->orderBy('id')
            ->select(['id', 'price', 'discount_percent'])
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $price = (float) $row->price;
                    $percent = (int) $row->discount_percent;
                    if ($price <= 0) {
                        continue;
                    }
                    $discounted = round($price * (100 - $percent) / 100, 2);
                    DB::table('properties')->where('id', $row->id)->update(['discount_price' => $discounted]);
                }
            });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('discount_percent');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->unsignedTinyInteger('discount_percent')->nullable()->after('price');
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('discount_price');
        });
    }
};
