<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_modifiers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');            // e.g. Extra Shot, Whipped Cream
            $t->decimal('price', 10, 2)->default(0);
            $t->string('kind', 30)->default('addon'); // addon | sugar | ice
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_modifiers');
    }
};
