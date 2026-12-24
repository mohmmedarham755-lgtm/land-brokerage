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
        Schema::create('payments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('customer_profile_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reference_number', 64)->nullable()->unique();
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('LKR');
            $table->string('status', 20)->default('pending');
            $table->dateTime('paid_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['customer_profile_id', 'status']);
            $table->index(['property_id', 'status']);
        });

        Schema::create('expenses', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('category', 100);
            $table->string('description', 255);
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('LKR');
            $table->date('expense_date');
            $table->string('reference_number', 64)->nullable()->unique();
            $table->string('receipt_path', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['category', 'expense_date']);
            $table->index('recorded_by');
        });

        Schema::create('commissions', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->decimal('rate_percent', 7, 4);
            $table->decimal('basis_amount', 15, 2);
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('LKR');
            $table->string('status', 20)->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['staff_id', 'status']);
            $table->index(['property_id', 'status']);
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 40);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'channel']);
        });

        Schema::create('website_settings', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('key', 120)->unique();
            $table->longText('value')->nullable();
            $table->string('type', 30)->default('string');
            $table->string('group', 60)->default('general');
            $table->boolean('is_public')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['group', 'is_public']);
        });

        Schema::create('translations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('key', 160);
            $table->char('locale', 2);
            $table->longText('value');
            $table->timestamps();
            $table->unique(['key', 'locale']);
            $table->index('locale');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
        Schema::dropIfExists('website_settings');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('payments');
    }
};
