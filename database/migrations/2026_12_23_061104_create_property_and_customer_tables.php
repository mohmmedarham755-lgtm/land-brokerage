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
        Schema::create('property_categories', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('properties', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('reference_number', 40)->unique();
            $table->foreignId('property_category_id')->constrained()->restrictOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->string('title', 255);
            $table->longText('description');
            $table->text('address');
            $table->decimal('land_size', 14, 4);
            $table->string('measurement_unit', 24);
            $table->decimal('price', 15, 2);
            $table->char('currency', 3)->default('LKR');
            $table->string('property_type', 30);
            $table->string('listing_type', 20);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('road_access')->nullable();
            $table->boolean('water_available')->nullable();
            $table->boolean('electricity_available')->nullable();
            $table->string('ownership_verification_status', 20)->default('pending');
            $table->string('publication_status', 20)->default('draft');
            $table->string('availability_status', 20)->default('available');
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['property_category_id', 'publication_status']);
            $table->index(['city_id', 'publication_status']);
            $table->index(['property_type', 'listing_type', 'availability_status']);
            $table->index('price');
            $table->index('assigned_staff_id');
        });

        Schema::create('property_images', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 50)->default('public');
            $table->string('path', 500);
            $table->string('alt_text', 255)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['property_id', 'path']);
            $table->index(['property_id', 'sort_order']);
        });

        Schema::create('property_translations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->char('locale', 2);
            $table->string('title', 255);
            $table->longText('description');
            $table->timestamps();
            $table->unique(['property_id', 'locale']);
            $table->index(['locale', 'title']);
        });

        Schema::create('property_features', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['property_id', 'name']);
        });

        Schema::create('property_documents', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_type', 60);
            $table->string('disk', 50)->default('private');
            $table->string('path', 500);
            $table->string('original_name', 255)->nullable();
            $table->timestamps();
            $table->index(['property_id', 'document_type']);
        });

        Schema::create('customer_profiles', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('phone', 32)->nullable()->index();
            $table->string('whatsapp_phone', 32)->nullable();
            $table->text('address')->nullable();
            $table->char('preferred_locale', 2)->default('en');
            $table->timestamps();
        });

        Schema::create('favorites', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'property_id']);
            $table->index(['property_id', 'created_at']);
        });

        Schema::create('customer_notes', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('customer_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->longText('note');
            $table->timestamps();
            $table->index(['customer_profile_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_notes');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('customer_profiles');
        Schema::dropIfExists('property_documents');
        Schema::dropIfExists('property_features');
        Schema::dropIfExists('property_translations');
        Schema::dropIfExists('property_images');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('property_categories');
    }
};
