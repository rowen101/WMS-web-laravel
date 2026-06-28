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
            CREATE OR REPLACE VIEW view_wm_cyclecount AS
            SELECT 
                wm_inventory.id AS inventory_id, 
                wm_location.warehouse_id, 
                wm_inventory.location_id, 
                wm_inventory.label_id, 
                wm_label.labelno, 
                wm_label.labeltype, 
                wm_inventory.itemmaster_id, 
                wm_itemmaster.ItemCode, 
                wm_itemmaster.description, 
                wm_inventory.quantityuom, 
                wm_inventory.quantity, 
                wm_inventory.cyclecountqty, 
                wm_inventory.expirydate, 
                wm_inventory.manufacturingdate, 
                wm_inventory.lotnum, 
                wm_location.loccode, 
                wm_location.locationtype, 
                wm_inventory.updatedby, 
                wm_inventory.updated_at
            FROM wm_inventory 
            INNER JOIN wm_location ON wm_inventory.location_id = wm_location.id 
            INNER JOIN wm_itemmaster ON wm_inventory.itemmaster_id = wm_itemmaster.id 
            LEFT OUTER JOIN wm_label ON wm_inventory.label_id = wm_label.id
            GROUP BY 
                wm_inventory.id, 
                wm_location.warehouse_id, 
                wm_inventory.location_id, 
                wm_inventory.label_id, 
                wm_label.labelno, 
                wm_label.labeltype, 
                wm_inventory.itemmaster_id, 
                wm_itemmaster.description, 
                wm_inventory.quantity, 
                wm_inventory.quantityuom, 
                wm_inventory.expirydate, 
                wm_itemmaster.ItemCode, 
                wm_inventory.manufacturingdate, 
                wm_inventory.lotnum, 
                wm_location.loccode, 
                wm_location.locationtype, 
                wm_inventory.recordsource, 
                wm_inventory.status, 
                wm_inventory.createdby, 
                wm_label.islock, 
                wm_inventory.created_at, 
                wm_label.referenceno, 
                wm_label.remarks, 
                wm_itemmaster.stockrestriction, 
                DATEDIFF( NOW(), wm_inventory.expirydate), 
                LPAD(MONTH(wm_inventory.expirydate), 2, '0'), 
                wm_inventory.cyclecountqty, 
                wm_inventory.updatedby, 
                wm_inventory.updated_at
            HAVING (wm_inventory.cyclecountqty >= 0)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_cyclecount');
    }
};
