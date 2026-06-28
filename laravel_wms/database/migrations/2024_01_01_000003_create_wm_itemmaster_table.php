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
        Schema::create('wm_itemmaster', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('wm_warehouse');
            $table->string('itemcode', 20);
            $table->string('referencecode', 20)->nullable();
            $table->string('description', 100);
            $table->string('shortdesc', 30)->nullable();
            $table->string('type', 20)->nullable();
            $table->string('handlingunit', 20);
            $table->string('abccode', 20);
            $table->decimal('unitcost', 18, 8)->default(0);
            $table->decimal('safestocklevel', 18, 8)->default(0);
            $table->integer('shelflife')->default(0);
            $table->char('shelflifeunit', 1)->default('D');
            $table->integer('salvagedays')->default(0);
            $table->char('stockrestriction', 1)->default('N');
            $table->string('lotformat', 20)->default('');
            $table->char('lotformatdate', 1)->default('M');
            $table->string('batchfindstrategy', 10)->default('FIFO');
            $table->integer('unitqtyperbatch')->default(1);
            $table->string('eachuom', 20);
            $table->integer('eachqtyperhandlingunit')->default(1);
            $table->string('handlingunitbarcode', 20)->nullable();
            $table->string('eachbarcode', 20)->nullable();
            $table->string('unitcontentuom', 20)->nullable();
            $table->integer('unitcontentqty')->nullable();
            $table->decimal('unitvolume', 10, 2)->default(0);
            $table->decimal('unitweight', 10, 2)->default(0);
            $table->integer('minreplenishmentlvl')->default(0);
            $table->integer('maxreplenishmentqty')->default(0);
            $table->integer('eachreplenishmentlvl')->default(0);
            $table->integer('eachhureplenishmentqty')->default(0);
            $table->string('caselocation', 20)->nullable();
            $table->string('eachlocation', 20)->nullable();
            $table->tinyInteger('isbatchmanaged')->default(0);
            $table->char('status', 1)->default('A');
            $table->string('createdby', 20)->nullable();
            $table->string('updatedby', 20)->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'itemcode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_itemmaster');
    }
};
