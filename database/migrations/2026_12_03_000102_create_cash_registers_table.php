<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cash_registers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->date('open_date');
            $t->decimal('opening_cash', 12, 2)->default(0);
            $t->decimal('closing_cash', 12, 2)->nullable();
            $t->decimal('expected_cash', 12, 2)->nullable();
            $t->decimal('difference', 12, 2)->nullable();
            $t->string('status', 20)->default('open'); // open | closed
            $t->timestamp('opened_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'open_date']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('cash_registers');
    }
};
