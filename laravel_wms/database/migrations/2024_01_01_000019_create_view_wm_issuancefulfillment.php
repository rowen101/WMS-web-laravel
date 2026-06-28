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
            CREATE OR REPLACE VIEW view_wm_issuancefulfillment AS
            SELECT 
                wm_issuanceheader.issuanceno, 
                wm_issuanceheader.warehouse_id, 
                wm_issuanceheader.issuancetype, 
                wm_issuanceheader.referenceno, 
                wm_issuanceheader.cusname, 
                wm_issuanceheader.status, 
                wm_issuancedetail.id AS issuancedetail_id, 
                wm_issuancedetail.itemmaster_id, 
                wm_itemmaster.description, 
                wm_issuancedetail.qtyordered, 
                wm_issuancedetail.qtyuom, 
                wm_issuancedetail.lotnumrequired, 
                wm_customer.cuscode, 
                wm_inventory.id AS inventory_id, 
                wm_inventory.quantity, 
                wm_inventory.quantityuom, 
                wm_inventory.prioritydate, 
                wm_inventory.expirydate, 
                wm_inventory.lotnum, 
                wm_issuancedetail.issuanceheader_id, 
                wm_issuanceheader.customer_id, 
                wm_inventory.label_id, 
                wm_location.loccode, 
                wm_location.locationtype, 
                wm_itemmaster.ItemCode, 
                wm_itemmaster.salvagedays, 
                ROUND(CAST(DATEDIFF( NOW(), wm_inventory.expirydate) AS Float) / DATEDIFF( wm_inventory.manufacturingdate, wm_inventory.expirydate) * 100, 2) AS freshness, 
                DATEDIFF( NOW(), wm_inventory.expirydate) AS daystoexpiry, 
                IFNULL(SUM(wm_movement_1.moveqty), 0) AS inventory_usedqty, 
                wm_inventory.location_id, 
                wm_label.labelno, 
                wm_issuancedetail.qtyserved, 
                IFNULL(SUM(wm_inventory_1.quantity), 0) AS qtypicked, 
                IFNULL(SUM(wm_movement.moveqty), 0) AS qtyallocated, 
                wm_inventory.receiptdetail_id, 
                wm_itemmaster.handlingunit, 
                wm_itemmaster.unitqtyperbatch, 
                wm_inventory.quantity - IFNULL(SUM(wm_movement_1.moveqty), 0) AS availableqty
            FROM wm_inventory 
            INNER JOIN wm_issuanceheader 
            INNER JOIN wm_issuancedetail ON wm_issuanceheader.id = wm_issuancedetail.issuanceheader_id 
            INNER JOIN wm_itemmaster ON wm_issuancedetail.itemmaster_id = wm_itemmaster.id ON wm_inventory.itemmaster_id = wm_itemmaster.id AND wm_inventory.quantityuom = wm_issuancedetail.qtyuom 
            INNER JOIN wm_location ON wm_inventory.location_id = wm_location.id 
            INNER JOIN wm_customer ON wm_issuanceheader.customer_id = wm_customer.id AND (CAST(DATEDIFF( NOW(), wm_inventory.expirydate) AS Float) / DATEDIFF( wm_inventory.manufacturingdate, wm_inventory.expirydate) * 100 > wm_customer.stockfreshness OR wm_customer.stockfreshness = 0) 
            INNER JOIN wm_label ON wm_inventory.label_id = wm_label.id 
            LEFT OUTER JOIN wm_inventory AS wm_inventory_1 ON wm_issuancedetail.qtyuom = wm_inventory_1.quantityuom AND wm_issuancedetail.id = wm_inventory_1.issuancedetail_id AND wm_issuancedetail.itemmaster_id = wm_inventory_1.itemmaster_id 
            LEFT OUTER JOIN wm_movement ON wm_issuancedetail.id = wm_movement.issuancedetail_id AND wm_movement.movementcode = 'SI' 
            LEFT OUTER JOIN wm_movement AS wm_movement_1 ON wm_inventory.id = wm_movement_1.inventory_id AND wm_movement_1.status <> 'X'
            WHERE (wm_customer.status = 'A') AND (wm_location.islockout = 0) AND (wm_inventory.status = 'G') AND (wm_inventory.lotnum = wm_issuancedetail.lotnumrequired) OR
                  (wm_customer.status = 'A') AND (wm_location.islockout = 0) AND (wm_inventory.status = 'G') AND (wm_issuancedetail.lotnumrequired IS NULL) AND (wm_location.warehouse_id = wm_issuanceheader.warehouse_id)
            GROUP BY wm_issuanceheader.issuanceno, wm_issuanceheader.warehouse_id, wm_issuanceheader.issuancetype, wm_issuanceheader.referenceno, wm_issuanceheader.cusname, wm_issuanceheader.status, wm_issuancedetail.id, 
                     wm_issuancedetail.itemmaster_id, wm_itemmaster.description, wm_issuancedetail.qtyordered, wm_issuancedetail.qtyuom, wm_issuancedetail.lotnumrequired, wm_customer.cuscode, wm_inventory.id, wm_inventory.quantity, 
                     wm_inventory.quantityuom, wm_inventory.prioritydate, wm_inventory.expirydate, wm_inventory.lotnum, wm_issuancedetail.issuanceheader_id, wm_issuanceheader.customer_id, wm_inventory.label_id, wm_location.loccode, 
                     wm_location.locationtype, wm_itemmaster.ItemCode, wm_itemmaster.salvagedays, wm_inventory.manufacturingdate, wm_movement_1.status, wm_inventory.location_id, wm_label.labelno, wm_label.labeltype, wm_issuancedetail.qtyserved, 
                     wm_inventory.receiptdetail_id, wm_itemmaster.handlingunit, wm_itemmaster.unitqtyperbatch
            HAVING (wm_inventory.quantity > IFNULL(SUM(wm_movement_1.moveqty), 0)) AND (wm_label.labeltype = 'GI') AND (wm_issuancedetail.qtyordered > IFNULL(SUM(wm_inventory_1.quantity), 0) + IFNULL(SUM(wm_movement.moveqty), 0) + wm_issuancedetail.qtyserved) 
                   AND (wm_issuanceheader.status IN ('O', 'P'))
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_issuancefulfillment');
    }
};
