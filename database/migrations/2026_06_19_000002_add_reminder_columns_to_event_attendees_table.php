<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_attendees', function (Blueprint $table): void {
            $table->timestamp('three_day_reminder_sent_at')->nullable()->after('email');
            $table->timestamp('twenty_four_hour_reminder_sent_at')->nullable()->after('three_day_reminder_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('event_attendees', function (Blueprint $table): void {
            $table->dropColumn([
                'three_day_reminder_sent_at',
                'twenty_four_hour_reminder_sent_at',
            ]);
        });
    }
};
