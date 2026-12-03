<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('printer_configs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name')->nullable();          // friendly name
            $t->string('device_id')->nullable();     // Bluetooth device id
            $t->string('driver', 30)->default('escpos');
            $t->unsignedInteger('paper_width_mm')->default(60);
            $t->unsignedInteger('paper_height_mm')->default(40);
            $t->string('bridge_url')->nullable();    // Android bridge endpoint
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('printer_configs');
    }
};
