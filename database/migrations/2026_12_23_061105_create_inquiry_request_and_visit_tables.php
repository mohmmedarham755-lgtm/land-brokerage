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
        Schema::create('inquiries', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('customer_profile_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('contact_name', 160);
            $table->string('contact_email', 254)->nullable();
            $table->string('contact_phone', 32)->nullable();
            $table->text('message')->nullable();
            $table->string('source', 20)->default('website');
            $table->string('status', 20)->default('new');
            $table->timestamp('follow_up_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'created_at']);
            $table->index(['property_id', 'status']);
            $table->index(['customer_profile_id', 'created_at']);
        });

        Schema::create('inquiry_notes', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('inquiry_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->longText('note');
            $table->timestamps();
            $table->index(['inquiry_id', 'created_at']);
        });

        Schema::create('inquiry_attachments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('inquiry_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 50)->default('private');
            $table->string('path', 500);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->timestamps();
            $table->index('inquiry_id');
        });

        Schema::create('inquiry_assignments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('inquiry_id')->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('unassigned_at')->nullable();
            $table->timestamps();
            $table->index(['inquiry_id', 'assigned_at']);
            $table->index(['staff_id', 'unassigned_at']);
        });

        Schema::create('buy_requests', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('customer_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('preferred_province_id')->nullable()->constrained('provinces')->restrictOnDelete();
            $table->foreignId('preferred_district_id')->nullable()->constrained('districts')->restrictOnDelete();
            $table->foreignId('preferred_city_id')->nullable()->constrained('cities')->restrictOnDelete();
            $table->foreignId('property_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('budget_min', 15, 2)->nullable();
            $table->decimal('budget_max', 15, 2)->nullable();
            $table->char('currency', 3)->default('LKR');
            $table->decimal('land_size_min', 14, 4)->nullable();
            $table->decimal('land_size_max', 14, 4)->nullable();
            $table->string('measurement_unit', 24)->nullable();
            $table->string('purpose', 120)->nullable();
            $table->longText('additional_requirements')->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['customer_profile_id', 'status']);
            $table->index(['preferred_province_id', 'preferred_district_id']);
            $table->index(['budget_min', 'budget_max']);
        });

        Schema::create('sell_requests', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('customer_profile_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('owner_name', 160);
            $table->string('contact_phone', 32);
            $table->string('contact_email', 254)->nullable();
            $table->foreignId('city_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('property_address')->nullable();
            $table->decimal('land_size', 14, 4);
            $table->string('measurement_unit', 24);
            $table->decimal('expected_price', 15, 2);
            $table->char('currency', 3)->default('LKR');
            $table->longText('description')->nullable();
            $table->string('verification_status', 20)->default('pending');
            $table->string('status', 20)->default('new');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['city_id', 'status']);
            $table->index(['verification_status', 'created_at']);
        });

        Schema::create('site_visits', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('customer_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('requested_at');
            $table->string('status', 20)->default('requested');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['assigned_staff_id', 'requested_at']);
            $table->index(['property_id', 'requested_at']);
            $table->index(['customer_profile_id', 'requested_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_visits');
        Schema::dropIfExists('sell_requests');
        Schema::dropIfExists('buy_requests');
        Schema::dropIfExists('inquiry_assignments');
        Schema::dropIfExists('inquiry_attachments');
        Schema::dropIfExists('inquiry_notes');
        Schema::dropIfExists('inquiries');
    }
};
