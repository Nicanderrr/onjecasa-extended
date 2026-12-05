<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pos_products', function (Blueprint $table) {
            if (! Schema::hasColumn('pos_products', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable()->after('branch_id')->index();
            }
        });

        Schema::table('pos_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('pos_payments', 'amount_received')) {
                $table->decimal('amount_received', 10, 2)->nullable()->after('amount');
            }
            if (! Schema::hasColumn('pos_payments', 'change_due')) {
                $table->decimal('change_due', 10, 2)->nullable()->after('amount_received');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pos_products', function (Blueprint $table) {
            if (Schema::hasColumn('pos_products', 'category_id')) $table->dropColumn('category_id');
        });
        Schema::table('pos_payments', function (Blueprint $table) {
            foreach (['amount_received', 'change_due'] as $column) {
                if (Schema::hasColumn('pos_payments', $column)) $table->dropColumn($column);
            }
        });
    }
};
