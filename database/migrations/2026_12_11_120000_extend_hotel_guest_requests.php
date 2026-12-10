<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('hotel_guest_requests', function (Blueprint $table) {
            $table->string('service_label')->nullable();
            $table->dateTime('preferred_at')->nullable();
            $table->string('stay_key', 64)->nullable();
            $table->string('approval_status')->nullable();
            $table->decimal('quoted_fee', 10, 2)->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->index(['restaurant_id', 'room_id', 'stay_key']);
        });
    }

    public function down(): void
    {
        Schema::table('hotel_guest_requests', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id', 'room_id', 'stay_key']);
            $table->dropColumn(['service_label', 'preferred_at', 'stay_key', 'approval_status', 'quoted_fee', 'decision_note']);
        });
    }
};
