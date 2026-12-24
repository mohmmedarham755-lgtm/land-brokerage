<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('amenities', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('group', 60)->default('general');
            $table->string('icon', 120)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('amenity_translations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->char('locale', 2);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['amenity_id', 'locale']);
            $table->index(['locale', 'name']);
        });

        Schema::create('amenity_property', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['amenity_id', 'property_id']);
            $table->index('property_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('amenity_property');
        Schema::dropIfExists('amenity_translations');
        Schema::dropIfExists('amenities');
    }
};
