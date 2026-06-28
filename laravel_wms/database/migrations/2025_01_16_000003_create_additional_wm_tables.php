<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create wm_dispatchdetail table (if not exists)
        if (!Schema::hasTable('wm_dispatchdetail')) {
            Schema::create('wm_dispatchdetail', function (Blueprint $table) {
                $table->id();
                $table->integer('dispatchheader_id');
                $table->integer('issuancedetail_id');
                $table->integer('inventory_id');
                $table->integer('itemmaster_id');
                $table->string('labelno', 50);
                $table->string('description', 100);
                $table->decimal('qtyserved', 18, 8);
                $table->string('qtyuom', 20);
                $table->string('lotnum', 20)->nullable();
                $table->datetime('expirydate');
                $table->datetime('manufacturingdate')->nullable();
                $table->string('inventorystatus', 10);
                $table->string('createdby', 20);
                $table->timestamps();
            });
        }

        // Create wm_importcustomer table (if not exists)
        if (!Schema::hasTable('wm_importcustomer')) {
            Schema::create('wm_importcustomer', function (Blueprint $table) {
                $table->string('cuscode', 5);
                $table->string('cusname', 5);
                $table->string('leadtime', 5);
                $table->string('stockfreshness', 5);
                $table->string('status', 5)->nullable();
            });
        }

        // Create wm_importinventory table (if not exists)
        if (!Schema::hasTable('wm_importinventory')) {
            Schema::create('wm_importinventory', function (Blueprint $table) {
                $table->integer('warehouse_id')->primary();
                $table->string('itemcode', 20)->nullable();
                $table->string('quantity', 20)->nullable();
                $table->string('quantityuom', 20)->nullable();
                $table->string('lotnum', 20)->nullable();
                $table->string('loccode', 20)->nullable();
                $table->string('totalunitweight', 20)->nullable();
            });
        }

        // Create wm_importitemmaster table (if not exists)
        if (!Schema::hasTable('wm_importitemmaster')) {
            Schema::create('wm_importitemmaster', function (Blueprint $table) {
                $table->integer('warehouse_id')->primary();
                $table->string('itemcode', 5);
                $table->string('referencecode', 5)->nullable();
                $table->string('description', 5);
                $table->string('shortdesc', 5)->nullable();
                $table->string('type', 5)->nullable();
                $table->string('handlingunit', 5);
                $table->string('abccode', 5);
                $table->string('unitcost', 5);
                $table->string('safestocklevel', 5);
                $table->string('shelflife', 5);
                $table->string('shelflifeunit', 5);
                $table->string('salvagedays', 5);
                $table->string('stockrestriction', 5);
                $table->string('lotformat', 5);
                $table->string('lotformatdate', 5);
                $table->string('batchfindstrategy', 5);
                $table->string('unitqtyperbatch', 5);
                $table->string('eachuom', 5);
                $table->string('eachqtyperhandlingunit', 5);
                $table->string('handlingunitbarcode', 5)->nullable();
                $table->string('eachbarcode', 5)->nullable();
                $table->string('unitcontentuom', 5)->nullable();
                $table->string('unitcontentqty', 5)->nullable();
                $table->string('unitvolume', 5);
                $table->string('unitweight', 5);
                $table->string('minreplenishmentlvl', 5);
                $table->string('maxreplenishmentqty', 5);
                $table->string('eachreplenishmentlvl', 5);
                $table->string('eachhureplenishmentqty', 5);
                $table->string('caselocation', 5)->nullable();
                $table->string('eachlocation', 5)->nullable();
                $table->string('isbatchmanaged', 5);
                $table->string('status', 5);
            });
        }

        // Create wm_importlocation table (if not exists)
        if (!Schema::hasTable('wm_importlocation')) {
            Schema::create('wm_importlocation', function (Blueprint $table) {
                $table->integer('warehouse_id')->primary();
                $table->string('room', 5)->nullable();
                $table->string('loccode', 5);
                $table->string('locationgroup', 5);
                $table->string('locationtype', 5);
                $table->string('abccode', 5);
                $table->string('description', 5);
                $table->string('batchcapacity', 5);
                $table->string('isactive', 5);
                $table->string('islockin', 5);
                $table->string('islockout', 5);
                $table->string('isoverflow', 5);
                $table->string('isvirtual', 5);
                $table->string('drivezone', 5)->nullable();
                $table->string('putawayorder', 5);
            });
        }



        // Create wm_Transport table (if not exists)
        if (!Schema::hasTable('wm_Transport')) {
            Schema::create('wm_Transport', function (Blueprint $table) {
                $table->string('DeliveryID', 50)->primary();
                $table->string('DeliveryBy', 50)->nullable();
            });
        }

        // Create wm_trucker table (if not exists)
        if (!Schema::hasTable('wm_trucker')) {
            Schema::create('wm_trucker', function (Blueprint $table) {
                $table->id();
                $table->string('truckercode', 20);
                $table->string('truckername', 100);
                $table->tinyInteger('isactive');
                $table->string('createdby', 20)->nullable();
                $table->string('updatedby', 20)->nullable();
                $table->timestamps();
            });
        }

        // Create wm_trucktype table (if not exists)
        if (!Schema::hasTable('wm_trucktype')) {
            Schema::create('wm_trucktype', function (Blueprint $table) {
                $table->id();
                $table->string('typecode', 20);
                $table->string('description', 50);
                $table->decimal('handlingweight', 18, 8)->nullable();
                $table->decimal('handlingvolume', 18, 8)->nullable();
                $table->integer('sortorder');
                $table->tinyInteger('isactive');
                $table->string('createdby', 20)->nullable();
                $table->string('updatedby', 20)->nullable();
                $table->timestamps();
            });
        }

        // Create wm_unitofmeasure table (if not exists)
        if (!Schema::hasTable('wm_unitofmeasure')) {
            Schema::create('wm_unitofmeasure', function (Blueprint $table) {
                $table->id();
                $table->string('shortname', 20);
                $table->string('longname', 50);
                $table->string('uomtype', 20);
                $table->tinyInteger('isactive');
                $table->string('createdby', 20)->nullable();
                $table->string('updatedby', 20)->nullable();
               $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_unitofmeasure');
        Schema::dropIfExists('wm_trucktype');
        Schema::dropIfExists('wm_trucker');
        Schema::dropIfExists('wm_Transport');
        Schema::dropIfExists('wm_importlocation');
        Schema::dropIfExists('wm_importitemmaster');
        Schema::dropIfExists('wm_importinventory');
        Schema::dropIfExists('wm_importcustomer');
        Schema::dropIfExists('wm_dispatchdetail');
    }
};
