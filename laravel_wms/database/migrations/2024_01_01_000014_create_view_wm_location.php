<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_location');

        DB::statement("
            CREATE OR REPLACE VIEW view_wm_location AS
            SELECT
                wm_location.id,
                wm_location.warehouse_id,
                wm_location.room_id,
                wm_location.loccode,
                wm_location.locationgroup,
                wm_location.locationtype,
                wm_location.abccode,
                wm_location.description,
                wm_location.batchcapacity,
                wm_location.isactive,
                wm_location.islockin,
                wm_location.islockout,
                wm_location.isoverflow,
                wm_location.isvirtual,
                wm_location.drivezone,
                derivedtbl_1.itemmaster_id,
                derivedtbl_1.itemcode,
                derivedtbl_1.description AS itemdescription,
                derivedtbl_1.restriction,
                (SELECT COUNT(DISTINCT wm_label.labelno) AS Expr1
                FROM wm_label INNER JOIN
                     wm_inventory AS inv ON inv.label_id = wm_label.id
                WHERE (inv.location_id = wm_location.id)) +
                (SELECT COUNT(DISTINCT lbl.labelno) AS Expr2
                FROM wm_movement AS mov INNER JOIN
                     wm_inventory AS inv1 ON inv1.id = mov.inventory_id INNER JOIN
                     wm_label AS lbl ON lbl.id = inv1.label_id
                WHERE (mov.locationto_id = wm_location.id)) AS utilizedqty,
                (SELECT COUNT(DISTINCT lbl1.labelno) AS Expr3
                FROM wm_label AS lbl1 INNER JOIN
                     wm_inventory AS inv2 ON inv2.label_id = lbl1.id
                WHERE (inv2.location_id = wm_location.id)) AS qtyonhand,
                wm_location.putawayorder
            FROM wm_location LEFT OUTER JOIN
                (SELECT DISTINCT
                     wm_inventory.location_id,
                     wm_location_2.loccode,
                     wm_label_2.labelno,
                     wm_inventory.itemmaster_id,
                     wm_itemmaster.itemcode,
                     wm_itemmaster.description,
                     (CASE wm_itemmaster.stockrestriction
                        WHEN 'M' THEN DATE_FORMAT(wm_inventory.expirydate, '%Y%m')
                        WHEN 'I' THEN wm_itemmaster.itemcode
                        ELSE DATE_FORMAT(wm_inventory.expirydate, '%Y%m%d')
                     END) AS restriction
                FROM wm_inventory INNER JOIN
                     wm_label AS wm_label_2 ON wm_label_2.id = wm_inventory.label_id INNER JOIN
                     wm_itemmaster ON wm_itemmaster.id = wm_inventory.itemmaster_id INNER JOIN
                     wm_location AS wm_location_2 ON wm_location_2.id = wm_inventory.location_id
                WHERE (wm_location_2.isoverflow = 0)
                UNION
                SELECT DISTINCT
                     wm_movement.locationto_id AS location_id,
                     wm_location_1.loccode,
                     wm_label_1.labelno,
                     wm_inventory_1.itemmaster_id,
                     wm_itemmaster_1.itemcode,
                     wm_itemmaster_1.description,
                     (CASE wm_itemmaster_1.stockrestriction
                        WHEN 'M' THEN DATE_FORMAT(wm_inventory_1.expirydate, '%Y%m')
                        WHEN 'I' THEN wm_itemmaster_1.itemcode
                        ELSE DATE_FORMAT(wm_inventory_1.expirydate, '%Y%m%d')
                     END) AS restriction
                FROM wm_movement INNER JOIN
                     wm_inventory AS wm_inventory_1 ON wm_inventory_1.id = wm_movement.inventory_id INNER JOIN
                     wm_label AS wm_label_1 ON wm_label_1.id = wm_inventory_1.label_id INNER JOIN
                     wm_itemmaster AS wm_itemmaster_1 ON wm_itemmaster_1.id = wm_inventory_1.itemmaster_id INNER JOIN
                     wm_location AS wm_location_1 ON wm_location_1.id = wm_movement.locationto_id
                WHERE (wm_location_1.isoverflow = 0) AND (wm_movement.status = 'O')
                ) AS derivedtbl_1 ON wm_location.id = derivedtbl_1.location_id
            GROUP BY
                wm_location.drivezone,
                wm_location.isvirtual,
                wm_location.isoverflow,
                wm_location.islockout,
                wm_location.islockin,
                wm_location.isactive,
                wm_location.batchcapacity,
                wm_location.description,
                wm_location.abccode,
                wm_location.locationgroup,
                wm_location.loccode,
                wm_location.warehouse_id,
                wm_location.room_id,
                wm_location.id,
                derivedtbl_1.itemmaster_id,
                derivedtbl_1.itemcode,
                derivedtbl_1.description,
                derivedtbl_1.restriction,
                wm_location.locationtype,
                wm_location.putawayorder
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_location');
    }
};
