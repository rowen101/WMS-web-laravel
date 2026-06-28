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
        DB::statement('DROP VIEW IF EXISTS view_wm_goodsreceived');

        DB::statement("
            CREATE OR REPLACE VIEW view_wm_goodsreceived AS
            SELECT
                rh.id AS receiptheader_id,
                rh.receiptno,
                rh.warehouse_id,
                rh.receiptdate,
                rh.receipttype,
                rh.referenceno,
                rh.documentno,
                rh.documentdate,
                rh.supplier_id,
                s.supcode,
                rh.supname,
                rh.deliveryno,
                rh.trucker,
                rh.plateno,
                rh.cvno,
                rh.driver,
                rh.arrivaldate,
                rh.unloadingstart,
                rh.unloadingfinish,
                rh.remarks,
                rh.recordsource,
                rh.tracecode,
                rh.status,
                rh.createdby,
                rh.updatedby,
                rh.created_at,
                rh.updated_at,
                rd.id AS receiptdetail_id,
                rd.itemmaster_id,
                im.itemcode,
                im.description,
                rd.qtyuom,
                rd.qtyreceived,
                rd.qtyconfirmed,
                rd.total_unitweight
            FROM wm_receiptheader rh
            INNER JOIN wm_receiptdetail rd ON rh.id = rd.receiptheader_id
            INNER JOIN wm_itemmaster im ON rd.itemmaster_id = im.id
            INNER JOIN wm_supplier s ON rh.supplier_id = s.id
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_goodsreceived');
    }
};
