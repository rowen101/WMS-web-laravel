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
        DB::statement('DROP VIEW IF EXISTS view_wm_movementpending');

        DB::statement("
            CREATE OR REPLACE VIEW view_wm_movementpending AS
            SELECT
                wm_movement.id AS movement_id,
                wm_movement.warehouse_id,
                wm_movement.picklist_id,
                wm_label.labelno,
                wm_inventory.itemmaster_id,
                wm_itemmaster.itemcode,
                wm_itemmaster.description,
                wm_movement.moveqty,
                wm_movement.moveuom,
                wm_movement.total_unitweight,
                wm_inventory.lotnum,
                wm_inventory.expirydate,
                wm_location_1.id AS locationfrom_id,
                wm_location_1.loccode AS locationfrom_code,
                wm_location_1.locationtype AS locationfrom_type,
                wm_movement.locationto_id,
                wm_location.loccode AS locationto_code,
                wm_location.locationtype AS locationto_type,
                wm_inventory.label_id,
                wm_movement.labelto_id,
                wm_movement.inventory_id,
                derivedtbl_1.transactionno,
                derivedtbl_1.transactiontype,
                wm_movement.processingtype,
                wm_movement.transaction_id,
                wm_movement.movementcode,
                wm_movement.moveupdatetime,
                derivedtbl_1.supcus_id,
                derivedtbl_1.referenceno,
                derivedtbl_1.documentno,
                derivedtbl_1.transactiondate,
                derivedtbl_1.transctionheader_id,
                wm_inventory.quantity,
                wm_inventory.quantityuom,
                wm_inventory.manufacturingdate,
                wm_inventory.status AS inventory_status,
                wm_movement.createdby,
                wm_movement.updatedby,
                wm_movement.created_at,
                wm_movement.updated_at,
                derivedtbl_1.supcusname,
                wm_location.drivezone,
                wm_label_1.labelno AS labelnoto,
                wm_label_1.labeltype AS labeltotype
            FROM wm_movement
            INNER JOIN wm_location ON wm_movement.locationto_id = wm_location.id
            INNER JOIN wm_inventory ON wm_movement.inventory_id = wm_inventory.id
            INNER JOIN wm_label ON wm_inventory.label_id = wm_label.id
            INNER JOIN wm_itemmaster ON wm_inventory.itemmaster_id = wm_itemmaster.id
            INNER JOIN wm_location AS wm_location_1 ON wm_inventory.location_id = wm_location_1.id
            LEFT OUTER JOIN wm_label AS wm_label_1 ON wm_movement.labelto_id = wm_label_1.id
            LEFT OUTER JOIN (
                SELECT
                    wm_issuancedetail.id AS issuancedetail_id,
                    0 AS receiptdetail_id,
                    wm_issuanceheader.id AS transctionheader_id,
                    wm_issuanceheader.issuanceno AS transactionno,
                    wm_issuanceheader.warehouse_id,
                    wm_issuanceheader.customer_id AS supcus_id,
                    wm_issuanceheader.cusname AS supcusname,
                    wm_issuanceheader.issuancetype AS transactiontype,
                    'SI' AS movementcode,
                    wm_issuanceheader.referenceno,
                    wm_issuanceheader.documentno,
                    wm_issuanceheader.transdate AS transactiondate
                FROM wm_issuanceheader
                INNER JOIN wm_issuancedetail ON wm_issuanceheader.id = wm_issuancedetail.issuanceheader_id
                UNION
                SELECT
                    0 AS issuancedetail_id,
                    wm_receiptdetail.id AS receiptdetail_id,
                    wm_receiptheader.id AS transactionheader_id,
                    wm_receiptheader.receiptno AS transactionno,
                    wm_receiptheader.warehouse_id,
                    wm_receiptheader.supplier_id AS supcus_id,
                    wm_receiptheader.supname AS supcusname,
                    wm_receiptheader.receipttype AS transactiontype,
                    'PA' AS movementcode,
                    wm_receiptheader.referenceno,
                    wm_receiptheader.documentno,
                    wm_receiptheader.receiptdate AS transactiondate
                FROM wm_receiptheader
                INNER JOIN wm_receiptdetail ON wm_receiptheader.id = wm_receiptdetail.receiptheader_id
            ) AS derivedtbl_1 ON wm_movement.warehouse_id = derivedtbl_1.warehouse_id
                AND wm_movement.movementcode = derivedtbl_1.movementcode
                AND wm_movement.issuancedetail_id = derivedtbl_1.issuancedetail_id
                AND wm_movement.receiptdetail_id = derivedtbl_1.receiptdetail_id
            WHERE (wm_movement.status <> 'X')
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_movementpending');
    }
};
