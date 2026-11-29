<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('title');
        });

        $used = [];

        foreach (DB::table('properties')->orderBy('id')->get() as $property) {
            $base = Str::slug($property->title) ?: "property-{$property->id}";
            $slug = $base;
            $suffix = 2;

            while (isset($used[$slug])) {
                $slug = "{$base}-{$suffix}";
                $suffix++;
            }

            $used[$slug] = true;

            DB::table('properties')
                ->where('id', $property->id)
                ->update(['slug' => $slug]);
        }
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
