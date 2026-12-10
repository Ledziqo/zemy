<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->string('guest_service_code')->nullable();
            $table->boolean('do_not_disturb')->default(false);
        });
        Schema::table('staff_profiles', fn (Blueprint $table) => $table->string('guest_service_department')->nullable());
        Schema::create('hotel_guest_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
            $table->string('room_label');
            $table->string('service');
            $table->string('department');
            $table->string('status')->default('pending');
            $table->unsignedSmallInteger('quantity')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('assigned_profile_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
            $table->string('assigned_name')->nullable();
            $table->timestamps();
            $table->index(['restaurant_id', 'department', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_guest_requests');
        Schema::table('staff_profiles', fn (Blueprint $table) => $table->dropColumn('guest_service_department'));
        Schema::table('restaurant_tables', fn (Blueprint $table) => $table->dropColumn(['guest_service_code', 'do_not_disturb']));
    }
};
