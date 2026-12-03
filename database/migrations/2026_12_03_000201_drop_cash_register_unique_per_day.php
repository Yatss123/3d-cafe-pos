<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cash_registers', function (Blueprint $t) {
            $t->index('user_id');
            $t->dropUnique(['user_id', 'open_date']);
        });
    }
    public function down(): void
    {
        Schema::table('cash_registers', function (Blueprint $t) {
            $t->unique(['user_id', 'open_date']);
            $t->dropIndex(['user_id']);
        });
    }
};
