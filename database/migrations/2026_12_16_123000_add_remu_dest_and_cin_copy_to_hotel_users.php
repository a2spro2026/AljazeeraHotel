<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotel_users', function (Blueprint $table) {
            $table->string('remu_dest', 10)->nullable()->after('salaire');
            $table->longText('cin_copy')->nullable()->after('photo');
        });
    }

    public function down(): void
    {
        Schema::table('hotel_users', function (Blueprint $table) {
            $table->dropColumn(['remu_dest', 'cin_copy']);
        });
    }
};
