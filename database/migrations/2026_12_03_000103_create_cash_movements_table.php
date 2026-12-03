<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cash_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cash_register_id')->nullable()->constrained('cash_registers')->nullOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('type', 30); // opening | addition | withdrawal | closing | expense_paid | refund
            $t->decimal('amount', 12, 2);
            $t->string('reason')->nullable();
            $t->string('reference')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
    }
};
