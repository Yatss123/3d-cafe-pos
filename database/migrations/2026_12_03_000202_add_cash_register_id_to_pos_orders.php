<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pos_orders', function (Blueprint $t) {
            $t->foreignId('cash_register_id')->nullable()->after('user_id')
                ->constrained('cash_registers')->nullOnDelete();
        });
    }
    public function down(): void
    {
        Schema::table('pos_orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('cash_register_id');
        });
    }
};
