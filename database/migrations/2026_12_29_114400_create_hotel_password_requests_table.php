<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_password_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_user_id')->constrained('hotel_users')->cascadeOnDelete();
            $table->string('email', 160);
            $table->string('status', 20)->default('pending');
            $table->string('sent_by', 60)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_password_requests');
    }
};
