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
        DB::statement('DROP VIEW IF EXISTS view_wm_movementhistory');

        DB::statement("
            CREATE OR REPLACE VIEW view_wm_movementhistory AS
            SELECT
                wm_movementhistory.id,
                wm_movementhistory.warehouse_id,
                wm_movementhistory.picklist_id,
                wm_itemmaster.itemcode,
                wm_itemmaster.description,
                wm_movementhistory.moveqty,
                wm_movementhistory.moveuom,
                wm_location_1.loccode AS locationfrom_code,
                wm_location_1.locationtype AS locationfrom_type,
                wm_movementhistory.locationto_id,
                wm_location.loccode AS locationto_code,
                wm_location.locationtype AS locationto_type,
                wm_movementhistory.inventory_id,
                wm_movementhistory.processingtype,
                wm_movementhistory.transaction_id,
                wm_movementhistory.movementcode,
                wm_movementhistory.createdby,
                wm_movementhistory.created_at,
                wm_location.drivezone,
                wm_movementhistory.movement_id,
                wm_movementhistory.inventoryfrom_id,
                wm_movementhistory.receiptdetail_id,
                wm_movementhistory.issuancedetail_id,
                wm_movementhistory.itemmaster_id,
                wm_movementhistory.locationfrom_id,
                wm_movementhistory.labelnofrom,
                wm_movementhistory.labelnoto,
                wm_movementhistory.labelfrom_id,
                wm_movementhistory.labelto_id,
                wm_movementhistory.moveqtyconfirmed,
                wm_movementhistory.lotnum,
                wm_movementhistory.lotnumconfirmed,
                wm_movementhistory.expirydate,
                wm_movementhistory.manufacturingdate,
                wm_movementhistory.moveupdatetime,
                wm_movementhistory.movedowndatetime,
                wm_movementhistory.movedby,
                wm_movementhistory.inventorystatus,
                wm_movementhistory.remarks,
                wm_movementhistory.status,
                wm_movementhistory.movementcreatedate,
                wm_movementhistory.movementcreatedby,
                wm_issuanceheader.issuanceno,
                wm_issuanceheader.issuancetype,
                wm_issuanceheader.transdate,
                wm_issuanceheader.cusname,
                wm_receiptheader.receiptno,
                wm_receiptheader.receipttype,
                wm_receiptheader.receiptdate,
                wm_receiptheader.supname
            FROM wm_receiptdetail
            INNER JOIN wm_receiptheader ON wm_receiptdetail.receiptheader_id = wm_receiptheader.id
            RIGHT OUTER JOIN wm_movementhistory
                INNER JOIN wm_location ON wm_movementhistory.locationto_id = wm_location.id
                INNER JOIN wm_itemmaster ON wm_movementhistory.itemmaster_id = wm_itemmaster.id
                INNER JOIN wm_location AS wm_location_1 ON wm_movementhistory.locationfrom_id = wm_location_1.id
                ON wm_receiptdetail.itemmaster_id = wm_movementhistory.itemmaster_id
                    AND wm_receiptdetail.id = wm_movementhistory.receiptdetail_id
            LEFT OUTER JOIN wm_issuanceheader
                INNER JOIN wm_issuancedetail ON wm_issuanceheader.id = wm_issuancedetail.issuanceheader_id
                ON wm_movementhistory.itemmaster_id = wm_issuancedetail.itemmaster_id
                    AND wm_movementhistory.issuancedetail_id = wm_issuancedetail.id
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_movementhistory');
    }
};
