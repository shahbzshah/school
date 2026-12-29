<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link wallet transactions back to the inventory item sell / sell payment
     * they belong to, so wallet payments made from the Item Sell screen can be
     * deducted, listed and refunded reliably.
     */
    public function up(): void
    {
        if (! Schema::hasTable('wallet_transactions')) {
            return;
        }

        Schema::table('wallet_transactions', function (Blueprint $blueprint): void {
            if (! Schema::hasColumn('wallet_transactions', 'item_sell_id')) {
                $blueprint->unsignedBigInteger('item_sell_id')->nullable()->index()->after('school_id');
            }

            if (! Schema::hasColumn('wallet_transactions', 'inventory_payment_id')) {
                $blueprint->unsignedBigInteger('inventory_payment_id')->nullable()->index()->after('item_sell_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('wallet_transactions')) {
            return;
        }

        Schema::table('wallet_transactions', function (Blueprint $blueprint): void {
            if (Schema::hasColumn('wallet_transactions', 'inventory_payment_id')) {
                $blueprint->dropColumn('inventory_payment_id');
            }

            if (Schema::hasColumn('wallet_transactions', 'item_sell_id')) {
                $blueprint->dropColumn('item_sell_id');
            }
        });
    }
};
