<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_order_items', function (Blueprint $t) {
            $t->json('customization')->nullable()->after('line_total');
            $t->timestamp('printed_at')->nullable()->after('customization');
        });
    }

    public function down(): void
    {
        Schema::table('pos_order_items', function (Blueprint $t) {
            $t->dropColumn(['customization', 'printed_at']);
        });
    }
};
