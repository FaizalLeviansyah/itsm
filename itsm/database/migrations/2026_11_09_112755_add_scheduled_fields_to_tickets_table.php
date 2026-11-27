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
        Schema::table('tickets', function (Blueprint $table) {
            // Scheduled Ticket Fields
            $table->boolean('is_scheduled')->default(false)->after('sla_breached');
            $table->datetime('scheduled_date')->nullable()->after('is_scheduled');
            $table->datetime('scheduled_end_date')->nullable()->after('scheduled_date');
            $table->enum('schedule_type', ['one_time', 'daily', 'weekly', 'monthly', 'yearly'])->default('one_time')->after('scheduled_end_date');
            $table->string('schedule_notes')->nullable()->after('schedule_type');
            $table->boolean('schedule_reminder_sent')->default(false)->after('schedule_notes');
            $table->integer('reminder_days_before')->default(1)->after('schedule_reminder_sent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn([
                'is_scheduled',
                'scheduled_date',
                'scheduled_end_date',
                'schedule_type',
                'schedule_notes',
                'schedule_reminder_sent',
                'reminder_days_before',
            ]);
        });
    }
};
