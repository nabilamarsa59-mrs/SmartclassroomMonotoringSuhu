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
        Schema::create('rooms', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->unsignedTinyInteger('floor');
    $table->boolean('is_active')->default(true);
    $table->decimal('temp_max', 4, 1)->default(28.0);      // batas suhu
    $table->unsignedTinyInteger('humidity_max')->default(75); // batas kelembapan
    $table->string('device_token', 64)->unique();          // token tiap sensor
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
