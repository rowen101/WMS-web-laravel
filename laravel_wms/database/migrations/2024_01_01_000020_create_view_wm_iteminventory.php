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
            CREATE OR REPLACE VIEW view_wm_iteminventory AS
            SELECT
                view_wm_inventoryrecord.warehouse_id,
                view_wm_inventoryrecord.itemmaster_id,
                wm_itemmaster.ItemCode,
                wm_itemmaster.description,
                wm_itemmaster.type,
                wm_itemmaster.handlingunit,
                wm_itemmaster.unitqtyperbatch,
                wm_itemmaster.eachuom,
                wm_itemmaster.eachqtyperhandlingunit,
                wm_itemmaster.minreplenishmentlvl,
                wm_itemmaster.maxreplenishmentqty,
                wm_itemmaster.eachhureplenishmentqty,
                wm_itemmaster.caselocation,
                wm_itemmaster.eachlocation,
                wm_itemmaster.status,
                view_wm_inventoryrecord.locationtype,
                wm_itemmaster.abccode,
                wm_itemmaster.safestocklevel,
                wm_itemmaster.unitvolume,
                wm_itemmaster.unitweight,
                SUM(view_wm_inventoryrecord.quantity) AS Inventory,
                view_wm_inventoryrecord.quantityuom,
                wm_itemmaster.eachreplenishmentlvl
            FROM view_wm_inventoryrecord
            INNER JOIN wm_itemmaster ON view_wm_inventoryrecord.itemmaster_id = wm_itemmaster.id AND view_wm_inventoryrecord.quantityuom = wm_itemmaster.handlingunit
            GROUP BY
                view_wm_inventoryrecord.itemmaster_id,
                wm_itemmaster.ItemCode,
                wm_itemmaster.description,
                wm_itemmaster.type,
                wm_itemmaster.handlingunit,
                wm_itemmaster.unitqtyperbatch,
                wm_itemmaster.eachuom,
                wm_itemmaster.eachqtyperhandlingunit,
                wm_itemmaster.minreplenishmentlvl,
                wm_itemmaster.maxreplenishmentqty,
                wm_itemmaster.eachhureplenishmentqty,
                wm_itemmaster.caselocation,
                wm_itemmaster.eachlocation,
                wm_itemmaster.status,
                view_wm_inventoryrecord.locationtype,
                view_wm_inventoryrecord.quantityuom,
                view_wm_inventoryrecord.warehouse_id,
                wm_itemmaster.abccode,
                wm_itemmaster.safestocklevel,
                wm_itemmaster.unitvolume,
                wm_itemmaster.unitweight,
                wm_itemmaster.eachreplenishmentlvl
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_iteminventory');
    }
};
