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
            CREATE OR REPLACE VIEW view_wm_issuancedetail AS
            SELECT 
                wm_issuancedetail.id, 
                wm_issuancedetail.issuanceheader_id, 
                wm_issuancedetail.linnum, 
                wm_issuancedetail.itemmaster_id, 
                wm_itemmaster.description, 
                wm_issuancedetail.qtyordered, 
                wm_issuancedetail.qtyuom, 
                wm_issuancedetail.qtyserved, 
                wm_itemmaster.ItemCode, 
                wm_issuancedetail.lotnumrequired, 
                IFNULL(SUM(wm_movement.moveqty), 0) AS qtyallocated, 
                IFNULL(SUM(wm_inventory.quantity), 0) AS qtypicked
            FROM wm_issuancedetail 
            LEFT OUTER JOIN wm_movement ON wm_movement.issuancedetail_id = wm_issuancedetail.id 
            LEFT OUTER JOIN wm_inventory ON wm_inventory.issuancedetail_id = wm_issuancedetail.id 
            INNER JOIN wm_itemmaster ON wm_itemmaster.id = wm_issuancedetail.itemmaster_id
            GROUP BY 
                wm_issuancedetail.id, 
                wm_issuancedetail.issuanceheader_id, 
                wm_issuancedetail.linnum, 
                wm_issuancedetail.itemmaster_id, 
                wm_itemmaster.description, 
                wm_issuancedetail.qtyordered, 
                wm_issuancedetail.qtyserved, 
                wm_issuancedetail.qtyuom, 
                wm_issuancedetail.lotnumrequired, 
                wm_itemmaster.ItemCode
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_issuancedetail');
    }
};
