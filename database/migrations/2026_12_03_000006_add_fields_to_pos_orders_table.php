<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_orders', function (Blueprint $t) {
            $t->string('order_number', 30)->nullable()->after('uuid');
            $t->string('note')->nullable()->after('status');
            $t->timestamp('ordered_at')->nullable()->after('note');
            $t->index('order_number');
        });
    }

    public function down(): void
    {
        Schema::table('pos_orders', function (Blueprint $t) {
            $t->dropIndex(['order_number']);
            $t->dropColumn(['order_number', 'note', 'ordered_at']);
        });
    }
};
