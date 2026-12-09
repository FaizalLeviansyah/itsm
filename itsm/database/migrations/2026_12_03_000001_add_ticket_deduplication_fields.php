<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->uuid('submission_key')->nullable()->unique();
            $table->unsignedBigInteger('submission_user_id')->nullable();
            $table->unsignedBigInteger('recurring_parent_id')->nullable()->unique();
        });
        Schema::table('ticket_comments', function (Blueprint $table) {
            $table->uuid('submission_key')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_comments', fn (Blueprint $table) => $table->dropColumn('submission_key'));
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['submission_key', 'submission_user_id', 'recurring_parent_id']);
        });
    }
};
