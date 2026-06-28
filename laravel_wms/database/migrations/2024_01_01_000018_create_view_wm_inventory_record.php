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
        DB::statement('DROP VIEW IF EXISTS view_wm_inventoryrecord');

        DB::statement("
            CREATE OR REPLACE VIEW view_wm_inventoryrecord AS
            SELECT
                inv.id AS inventory_id,
                inv.warehouse_id,
                inv.location_id,
                rom.description AS rdescription,
                inv.label_id,
                lbl.labelno,
                lbl.labeltype,
                inv.receiptdetail_id,
                rh.receiptno,
                rh.receiptdate,
                rh.supname,
                rh.cvno,
                inv.issuancedetail_id,
                ih.issuanceno,
                ih.cusname,
                inv.itemmaster_id,
                im.itemcode,
                im.description,
                inv.quantity,
                inv.quantityuom,
                inv.total_unitweight,
                inv.prioritydate,
                inv.expirydate,
                inv.manufacturingdate,
                inv.lotnum,
                loc.loccode,
                loc.locationtype,
                inv.recordsource,
                inv.status,
                inv.createdby,
                inv.created_at,
                lbl.islock,
                lbl.referenceno,
                lbl.remarks AS labelremarks,
                inv.lastmovement_id,
                (CASE
                    WHEN inv.expirydate IS NOT NULL
                        AND inv.manufacturingdate IS NOT NULL
                        AND inv.expirydate > inv.manufacturingdate
                        AND inv.expirydate > CURDATE()
                    THEN ROUND(CAST(DATEDIFF(inv.expirydate, CURDATE()) AS DECIMAL)
                        / DATEDIFF(inv.expirydate, inv.manufacturingdate) * 100, 2)
                    ELSE 0
                END) AS freshness,
                COUNT(mov.id) AS countmovementpending,
                rh.receipttype,
                ih.issuancetype,
                IFNULL(SUM(mov.moveqty), 0) AS qtymovementpending,
                id_detail.issuanceheader_id,
                rd.receiptheader_id,
                (CASE im.stockrestriction
                    WHEN 'M' THEN DATE_FORMAT(inv.expirydate, '%Y%m')
                    WHEN 'I' THEN im.itemcode
                    ELSE DATE_FORMAT(inv.expirydate, '%Y%m%d')
                END) AS restriction,
                DATEDIFF(inv.expirydate, CURDATE()) AS daystoexpiry,
                YEAR(inv.expirydate) AS expiryyear,
                LPAD(MONTH(inv.expirydate), 2, '0') AS expirymonth,
                LPAD(DAY(inv.expirydate), 2, '0') AS expiryday,
                lbl.printcount,
                lbl.printerId
            FROM wm_inventory inv
            INNER JOIN wm_location loc ON inv.location_id = loc.id
            INNER JOIN wm_warehouse wh ON loc.warehouse_id = wh.id
            LEFT OUTER JOIN wm_rooms rom ON loc.room_id = rom.id
            INNER JOIN wm_itemmaster im ON inv.itemmaster_id = im.id
            LEFT OUTER JOIN wm_label lbl ON inv.label_id = lbl.id
            LEFT OUTER JOIN wm_issuancedetail id_detail ON inv.issuancedetail_id = id_detail.id
            LEFT OUTER JOIN wm_issuanceheader ih ON id_detail.issuanceheader_id = ih.id
            LEFT OUTER JOIN wm_receiptdetail rd ON inv.receiptdetail_id = rd.id
            LEFT OUTER JOIN wm_receiptheader rh ON rd.receiptheader_id = rh.id
            LEFT OUTER JOIN wm_movement mov ON inv.id = mov.inventory_id
            GROUP BY
                inv.id, loc.warehouse_id, rom.description ,inv.location_id, inv.label_id, lbl.labelno, lbl.labeltype,
                inv.receiptdetail_id, rh.receiptno, rh.receiptdate, rh.supname, rh.cvno,
                inv.issuancedetail_id,
                ih.issuanceno, ih.cusname, inv.itemmaster_id, im.description, inv.quantity,
                inv.quantityuom, inv.total_unitweight, inv.prioritydate, inv.expirydate, im.itemcode, inv.manufacturingdate,
                inv.lotnum, loc.loccode, loc.locationtype, inv.recordsource, inv.status,
                inv.createdby, lbl.islock, inv.created_at, lbl.referenceno, lbl.remarks,
                inv.lastmovement_id, rh.receipttype, ih.issuancetype, id_detail.issuanceheader_id,
                rd.receiptheader_id, im.stockrestriction, lbl.printcount, lbl.printerId ORDER BY
    inv.id ASC;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_inventoryrecord');
    }
};
