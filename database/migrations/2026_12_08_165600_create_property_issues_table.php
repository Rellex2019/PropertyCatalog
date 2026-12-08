<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('severity', 16)->default('warning');
            $table->string('title');
            $table->text('message')->nullable();
            $table->boolean('is_hide')->default(false);
            $table->json('meta')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'code']);
            $table->index(['severity', 'is_hide']);
            $table->index(['is_hide', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_issues');
    }
};
