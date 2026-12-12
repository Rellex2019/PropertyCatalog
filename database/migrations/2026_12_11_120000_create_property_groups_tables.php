<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('property_group_property', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_group_id')->constrained('property_groups')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['property_group_id', 'property_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_group_property');
        Schema::dropIfExists('property_groups');
    }
};
