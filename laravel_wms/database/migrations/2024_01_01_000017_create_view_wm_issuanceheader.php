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
            CREATE OR REPLACE VIEW view_wm_issuanceheader AS
            SELECT 
                wm_issuanceheader.id, 
                wm_issuanceheader.issuanceno, 
                wm_issuanceheader.warehouse_id, 
                wm_issuanceheader.customer_id, 
                wm_issuanceheader.issuancetype, 
                wm_issuanceheader.referenceno, 
                wm_issuanceheader.documentno, 
                wm_issuanceheader.transdate, 
                wm_issuanceheader.duedate, 
                wm_issuanceheader.cusname, 
                wm_issuanceheader.remarks, 
                wm_issuanceheader.status, 
                wm_issuanceheader.tracecode, 
                wm_issuanceheader.recordsource, 
                wm_issuanceheader.createdby, 
                wm_issuanceheader.updatedby, 
                wm_issuanceheader.created_at, 
                wm_issuanceheader.updated_at, 
                SUM(view_wm_issuancedetail.qtyordered) AS totalordered, 
                SUM(view_wm_issuancedetail.qtyallocated) AS totalallocated, 
                SUM(view_wm_issuancedetail.qtypicked) AS totalpicked, 
                SUM(view_wm_issuancedetail.qtyserved) AS totalserved
            FROM wm_issuanceheader 
            INNER JOIN view_wm_issuancedetail ON wm_issuanceheader.id = view_wm_issuancedetail.issuanceheader_id
            GROUP BY 
                wm_issuanceheader.id, 
                wm_issuanceheader.issuanceno, 
                wm_issuanceheader.warehouse_id, 
                wm_issuanceheader.customer_id, 
                wm_issuanceheader.issuancetype, 
                wm_issuanceheader.referenceno, 
                wm_issuanceheader.documentno, 
                wm_issuanceheader.transdate, 
                wm_issuanceheader.duedate, 
                wm_issuanceheader.cusname, 
                wm_issuanceheader.remarks, 
                wm_issuanceheader.status, 
                wm_issuanceheader.tracecode, 
                wm_issuanceheader.recordsource, 
                wm_issuanceheader.createdby, 
                wm_issuanceheader.updatedby, 
                wm_issuanceheader.created_at, 
                wm_issuanceheader.updated_at
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_issuanceheader');
    }
};
