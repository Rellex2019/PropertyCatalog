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
            $table->string('status')->default('Опубликован')->change();
        });

        DB::table('properties')->where('is_active', true)->update(['status' => 'Опубликован']);
        DB::table('properties')->where('is_active', false)->update(['status' => 'Скрыт']);

        Schema::table('properties', function (Blueprint $table) {
            $table->dropIndex(['type', 'status']);
            $table->index(['type', 'status']);
            $table->dropColumn('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('is_featured');
        });

        DB::table('properties')->where('status', 'Опубликован')->update(['is_active' => true]);
        DB::table('properties')->whereIn('status', ['Скрыт', 'Продан'])->update(['is_active' => false]);

        Schema::table('properties', function (Blueprint $table) {
            $table->string('status')->default('Продажа')->change();
            $table->dropIndex(['type', 'status']);
            $table->index(['type', 'status']);
        });
    }
};
