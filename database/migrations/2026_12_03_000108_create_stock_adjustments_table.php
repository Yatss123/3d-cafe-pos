<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $t) {
            $t->id();
            $t->string('item_type', 30); // ingredient | supply
            $t->unsignedBigInteger('item_id');
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('type', 20); // in | out | adjust
            $t->decimal('quantity', 12, 3);
            $t->string('reason')->nullable();
            $t->string('reference')->nullable();
            $t->timestamps();
            $t->index(['item_type', 'item_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
