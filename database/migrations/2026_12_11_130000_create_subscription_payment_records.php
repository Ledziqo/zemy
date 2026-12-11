<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payment_method')->nullable();
            $table->date('next_payment_due');
            $table->timestamp('verified_at');
            $table->uuid('submission_id')->nullable()->unique();
            $table->index(['restaurant_id', 'verified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payment_records');
    }
};
