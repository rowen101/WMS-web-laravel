<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW view_wm_inventory_pivot AS
            SELECT 
                itemmaster_id,
                warehouse_id,
                description,
                SUM(CASE WHEN locationtype = 'RECEIVING' THEN quantity ELSE 0 END) AS RECEIVING,
                SUM(CASE WHEN locationtype = 'SHIPPING' THEN quantity ELSE 0 END) AS SHIPPING,
                SUM(CASE WHEN locationtype = 'CASEPICK' THEN quantity ELSE 0 END) AS CASEPICK,
                SUM(CASE WHEN locationtype = 'PIECEPICK' THEN quantity ELSE 0 END) AS PIECEPICK,
                SUM(CASE WHEN locationtype = 'BULKPICK' THEN quantity ELSE 0 END) AS BULKPICK,
                SUM(CASE WHEN locationtype = 'BULKSTORAGE' THEN quantity ELSE 0 END) AS BULKSTORAGE,
                SUM(CASE WHEN locationtype = 'DISCREPANCY' THEN quantity ELSE 0 END) AS DISCREPANCY,
                SUM(CASE WHEN locationtype = 'DAMAGED' THEN quantity ELSE 0 END) AS DAMAGED
            FROM view_wm_inventoryrecord
            GROUP BY itemmaster_id, warehouse_id, description
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_inventory_pivot');
    }
};
