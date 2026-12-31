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
        Schema::table('buy_requests', function (Blueprint $table): void {
            $table->foreignId('assigned_staff_id')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('internal_notes')
                ->nullable()
                ->after('assigned_staff_id');
            $table->index(['assigned_staff_id', 'status']);
        });

        Schema::table('sell_requests', function (Blueprint $table): void {
            $table->foreignId('assigned_staff_id')
                ->nullable()
                ->after('verified_by')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('internal_notes')
                ->nullable()
                ->after('assigned_staff_id');
            $table->index(['assigned_staff_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sell_requests', function (Blueprint $table): void {
            $table->dropIndex(['assigned_staff_id', 'status']);
            $table->dropConstrainedForeignId('assigned_staff_id');
            $table->dropColumn('internal_notes');
        });

        Schema::table('buy_requests', function (Blueprint $table): void {
            $table->dropIndex(['assigned_staff_id', 'status']);
            $table->dropConstrainedForeignId('assigned_staff_id');
            $table->dropColumn('internal_notes');
        });
    }
};
