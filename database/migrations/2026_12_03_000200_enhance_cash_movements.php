<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cash_movements', function (Blueprint $t) {
            $t->string('provided_by')->nullable()->after('reference');     // person who provided / received cash
            $t->string('category')->nullable()->after('provided_by');       // owner | float | other (for additions)
            $t->text('remarks')->nullable()->after('category');             // optional remarks
            $t->decimal('previous_balance', 12, 2)->nullable()->after('remarks');
            $t->decimal('updated_balance', 12, 2)->nullable()->after('previous_balance');
            $t->foreignId('correction_of_id')->nullable()->after('updated_balance')
                ->constrained('cash_movements')->nullOnDelete();
            $t->string('uuid')->nullable()->unique()->after('id');          // offline dedup
        });
    }
    public function down(): void
    {
        Schema::table('cash_movements', function (Blueprint $t) {
            $t->dropColumn([
                'provided_by', 'category', 'remarks',
                'previous_balance', 'updated_balance', 'correction_of_id', 'uuid',
            ]);
        });
    }
};
