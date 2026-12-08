<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('properties')->where('type', 'Студия')->update([
            'type' => 'Квартира',
            'rooms' => 0,
        ]);

        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('area', 10, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('area', 10, 2)->nullable(false)->change();
        });
    }
};
