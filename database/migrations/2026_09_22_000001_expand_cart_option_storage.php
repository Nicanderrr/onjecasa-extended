<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('carts') && Schema::hasColumn('carts', 'color')) {
            Schema::table('carts', fn (Blueprint $table) => $table->text('color')->nullable()->change());
        }

        if (Schema::hasTable('order_products') && Schema::hasColumn('order_products', 'color')) {
            Schema::table('order_products', fn (Blueprint $table) => $table->text('color')->nullable()->change());
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('carts') && Schema::hasColumn('carts', 'color')) {
            Schema::table('carts', fn (Blueprint $table) => $table->string('color')->nullable()->change());
        }

        if (Schema::hasTable('order_products') && Schema::hasColumn('order_products', 'color')) {
            Schema::table('order_products', fn (Blueprint $table) => $table->string('color')->nullable()->change());
        }
    }
};
