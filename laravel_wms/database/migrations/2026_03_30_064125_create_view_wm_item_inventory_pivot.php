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
        // Add indexes for better performance
        Schema::table('wm_inventory', function (Blueprint $table) {
            // Composite index for the most common queries
            $table->index(['itemmaster_id', 'quantityuom', 'location_id'], 'idx_inventory_composite');
            $table->index('warehouse_id', 'idx_inventory_warehouse');
        });

        Schema::table('wm_location', function (Blueprint $table) {
            $table->index('locationtype', 'idx_location_type');
        });

        Schema::table('wm_itemmaster', function (Blueprint $table) {
            $table->index('itemcode', 'idx_itemmaster_code');
            $table->index('status', 'idx_itemmaster_status');
            $table->index('handlingunit', 'idx_itemmaster_handlingunit');
        });

        // Create the optimized view
        DB::statement("
            CREATE OR REPLACE VIEW view_wm_item_inventory_pivot AS
            WITH InventoryAggregated AS (
                SELECT
                    inv.itemmaster_id,
                    inv.quantityuom,
                    loc.locationtype,
                    SUM(inv.quantity) AS total_quantity
                FROM wm_inventory inv
                INNER JOIN wm_location loc ON loc.id = inv.location_id
                WHERE inv.quantity IS NOT NULL
                GROUP BY inv.itemmaster_id, inv.quantityuom, loc.locationtype
            )
            SELECT
                -- Item Master Details
                im.id AS itemmaster_id,
                im.warehouse_id,
                im.itemcode,
                im.description,
                im.type,
                im.handlingunit,
                im.abccode,
                im.unitqtyperbatch,
                im.eachuom,
                im.eachqtyperhandlingunit,
                im.minreplenishmentlvl,
                im.maxreplenishmentqty,
                im.eachhureplenishmentqty,
                im.eachreplenishmentlvl,
                im.status,

                -- Inventory by Location Type (using handling unit UOM)
                COALESCE(SUM(CASE WHEN ia.locationtype = 'SHIPPING' AND ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) AS shipping,
                COALESCE(SUM(CASE WHEN ia.locationtype = 'CASEPICK' AND ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) AS casepick,
                COALESCE(SUM(CASE WHEN ia.locationtype = 'RECEIVING' AND ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) AS receiving,
                COALESCE(SUM(CASE WHEN ia.locationtype = 'BULKSTORAGE' AND ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) AS bulkstorage,
                COALESCE(SUM(CASE WHEN ia.locationtype = 'DISCREPANCY' AND ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) AS discrepancy,
                COALESCE(SUM(CASE WHEN ia.locationtype = 'DAMAGE' AND ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) AS damage,

                -- Additional location types if needed
                COALESCE(SUM(CASE WHEN ia.locationtype = 'BULKPICK' AND ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) AS bulkpick,
                COALESCE(SUM(CASE WHEN ia.locationtype = 'PIECEPICK' AND ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) AS piecepick,

                -- Total Inventory (all location types, handling unit UOM)
                COALESCE(SUM(CASE WHEN ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) AS total_inventory_handlingunit,

                -- Inventory in Each UOM (for reporting)
                COALESCE(SUM(CASE WHEN ia.locationtype = 'CASEPICK' AND ia.quantityuom = 'EACH' THEN ia.total_quantity END), 0) AS casepick_each,
                COALESCE(SUM(CASE WHEN ia.locationtype = 'BULKSTORAGE' AND ia.quantityuom = 'EACH' THEN ia.total_quantity END), 0) AS bulkstorage_each,
                COALESCE(SUM(CASE WHEN ia.quantityuom = 'EACH' THEN ia.total_quantity END), 0) AS total_inventory_each,

                -- Replenishment calculations
                CASE
                    WHEN COALESCE(SUM(CASE WHEN ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) < im.minreplenishmentlvl
                    THEN 'Below Minimum'
                    WHEN COALESCE(SUM(CASE WHEN ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) > im.maxreplenishmentqty
                    THEN 'Above Maximum'
                    ELSE 'OK'
                END AS replenishment_status,

                -- Stock status
                CASE
                    WHEN COALESCE(SUM(CASE WHEN ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) <= 0
                    THEN 'Out of Stock'
                    WHEN COALESCE(SUM(CASE WHEN ia.quantityuom = im.handlingunit THEN ia.total_quantity END), 0) <= im.eachreplenishmentlvl
                    THEN 'Low Stock'
                    ELSE 'In Stock'
                END AS stock_status

            FROM wm_itemmaster im
            LEFT JOIN InventoryAggregated ia ON ia.itemmaster_id = im.id
            WHERE im.status = 'A'  -- Only active items
                AND EXISTS (
                    SELECT 1
                    FROM view_wm_iteminventory vi
                    WHERE vi.itemmaster_id = im.id
                    LIMIT 1
                )
            GROUP BY
                im.id,
                im.warehouse_id,
                im.itemcode,
                im.description,
                im.type,
                im.handlingunit,
                im.abccode,
                im.unitqtyperbatch,
                im.eachuom,
                im.eachqtyperhandlingunit,
                im.minreplenishmentlvl,
                im.maxreplenishmentqty,
                im.eachhureplenishmentqty,
                im.eachreplenishmentlvl,
                im.status
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_item_inventory_pivot');

        // Remove indexes (optional - you may want to keep them)
        Schema::table('wm_inventory', function (Blueprint $table) {
            $table->dropIndex('idx_inventory_composite');
            $table->dropIndex('idx_inventory_warehouse');
        });

        Schema::table('wm_location', function (Blueprint $table) {
            $table->dropIndex('idx_location_type');
        });

        Schema::table('wm_itemmaster', function (Blueprint $table) {
            $table->dropIndex('idx_itemmaster_code');
            $table->dropIndex('idx_itemmaster_status');
            $table->dropIndex('idx_itemmaster_handlingunit');
        });
    }
};
