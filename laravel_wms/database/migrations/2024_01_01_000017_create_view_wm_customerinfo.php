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
            CREATE OR REPLACE VIEW view_wm_customerinfo AS
            SELECT
                wm_customer.id,
                wm_customer.cuscode,
                wm_customer.cusname,
                wm_customer.leadtime,
                wm_customer.stockfreshness,
                wm_customer.status,
                wm_contactinfo.contactname,
                wm_contactinfo.address1,
                wm_contactinfo.address2,
                wm_contactinfo.town,
                wm_contactinfo.province,
                wm_contactinfo.country,
                wm_contactinfo.postal,
                wm_contactinfo.cellphone,
                wm_contactinfo.telephone,
                wm_contactinfo.emailaddress,
                wm_contactinfo.route
            FROM wm_customer
            LEFT OUTER JOIN wm_contactinfo ON wm_customer.id = wm_contactinfo.contactreference_id
            WHERE (wm_contactinfo.contacttype = 'C')
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_wm_customerinfo');
    }
};
