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
            CREATE OR REPLACE VIEW view_wm_goodsissued AS
            SELECT
                wm_issuanceheader.id AS issuanceheader_id,
                wm_issuanceheader.issuanceno,
                wm_issuanceheader.warehouse_id,
                wm_issuanceheader.customer_id,
                wm_customer.cuscode,
                wm_issuanceheader.cusname,
                wm_issuanceheader.issuancetype,
                wm_issuanceheader.referenceno,
                wm_issuanceheader.documentno,
                wm_issuanceheader.transdate,
                wm_issuanceheader.duedate,
                wm_issuanceheader.remarks,
                wm_issuanceheader.status AS issuancestatus,
                wm_issuanceheader.tracecode,
                wm_issuanceheader.recordsource,
                wm_issuanceheader.createdby,
                wm_issuanceheader.updatedby,
                wm_issuanceheader.created_at,
                wm_issuanceheader.updated_at,
                wm_issuancedetail.id AS issuancedetail_id,
                wm_issuancedetail.itemmaster_id,
                wm_itemmaster.ItemCode,
                wm_itemmaster.description,
                wm_issuancedetail.qtyuom,
                wm_issuancedetail.qtyordered,
                wm_issuancedetail.qtyserved,
                wm_issuancedetail.total_unitweight, 
                wm_dispatchplan.dispatchheader_id,
                wm_dispatchheader.dispatchno,
                wm_dispatchheader.dispatchdate,
                wm_dispatchheader.waybillno,
                wm_dispatchheader.waybilldate,
                wm_dispatchheader.truckercode,
                wm_dispatchheader.trucktype,
                wm_dispatchheader.driver,
                wm_dispatchheader.plateno,
                wm_dispatchheader.shipmode,
                wm_dispatchheader.deliverydate,
                wm_dispatchheader.departuredate,
                wm_dispatchheader.route,
                wm_dispatchheader.volume,
                wm_dispatchheader.weight,
                wm_dispatchheader.documentno AS dispatchdocuments,
                wm_dispatchheader.amount,
                wm_dispatchheader.loadingstart,
                wm_dispatchheader.loadingfinish,
                wm_dispatchheader.remarks AS dispatchremarks,
                wm_dispatchheader.status AS dispatchstatus
            FROM wm_dispatchheader
            INNER JOIN wm_dispatchplan ON wm_dispatchheader.id = wm_dispatchplan.dispatchheader_id
            RIGHT OUTER JOIN wm_issuanceheader
            INNER JOIN wm_issuancedetail ON wm_issuanceheader.id = wm_issuancedetail.issuanceheader_id
            INNER JOIN wm_itemmaster ON wm_issuancedetail.itemmaster_id = wm_itemmaster.id
            INNER JOIN wm_customer ON wm_issuanceheader.customer_id = wm_customer.id ON wm_dispatchplan.issuanceheader_id = wm_issuanceheader.id
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_goodsissued');
    }
};
