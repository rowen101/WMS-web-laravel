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
        DB::statement('DROP VIEW IF EXISTS view_wm_picklist');

        DB::statement("
            CREATE OR REPLACE VIEW view_wm_picklist AS
            SELECT
                view_wm_movementpending.itemcode,
                view_wm_movementpending.locationfrom_code,
                view_wm_movementpending.labelno,
                view_wm_movementpending.lotnum,
                view_wm_movementpending.picklist_id,
                view_wm_movementpending.supcusname,
                view_wm_movementpending.warehouse_id,
                view_wm_movementpending.expirydate,
                view_wm_movementpending.description,
                view_wm_movementpending.moveuom,
                view_wm_movementpending.transactionno,
                view_wm_movementpending.moveqty,
                IFNULL(view_wm_movementpending.drivezone, ' ') AS zone,
                wm_warehouse.code AS warcode,
                wm_warehouse.description AS warname,
                wm_picklist.primaryassignee,
                wm_picklist.secondaryassignee,
                wm_picklist.checker,
                IFNULL(view_wm_customerinfo.address1, '') + ' ' + IFNULL(view_wm_customerinfo.address2, '') + ', ' + IFNULL(view_wm_customerinfo.town, '') + ' ' + IFNULL(view_wm_customerinfo.province, '') AS address,
                wm_issuanceheader.issuancetype AS issuance_type,
                wm_issuanceheader.referenceno AS issuance_reference,
                wm_issuanceheader.documentno AS issuance_doc,
                wm_issuanceheader.transdate AS issuance_date,
                wm_issuanceheader.duedate AS issuance_duedate,
                wm_issuanceheader.cusname AS customer_name,
                wm_issuanceheader.remarks AS issuance_remarks,
                view_wm_movementpending.movement_id
            FROM view_wm_movementpending
            INNER JOIN wm_warehouse ON view_wm_movementpending.warehouse_id = wm_warehouse.id
            INNER JOIN wm_picklist ON view_wm_movementpending.picklist_id = wm_picklist.id
            INNER JOIN view_wm_customerinfo ON view_wm_movementpending.supcus_id = view_wm_customerinfo.id
            LEFT OUTER JOIN wm_issuanceheader ON wm_warehouse.id = wm_issuanceheader.warehouse_id
                AND view_wm_movementpending.transctionheader_id = wm_issuanceheader.id
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_picklist');
    }
};
