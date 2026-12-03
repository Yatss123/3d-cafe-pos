<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $t->decimal('quantity', 12, 3);
            $t->string('unit', 30)->nullable();
            $t->timestamps();
            $t->unique(['product_id', 'ingredient_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
