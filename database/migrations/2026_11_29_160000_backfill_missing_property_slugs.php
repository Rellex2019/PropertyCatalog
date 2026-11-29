<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $used = [];

        foreach (DB::table('properties')->whereNotNull('slug')->pluck('slug') as $slug) {
            $used[Str::slug($slug)] = true;
        }

        foreach (DB::table('properties')->whereNull('slug')->orderBy('id')->get() as $property) {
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

    public function down(): void {}
};
