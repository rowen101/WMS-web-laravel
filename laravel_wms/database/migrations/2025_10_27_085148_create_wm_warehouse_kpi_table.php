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
        Schema::create('wm_warehouse_kpi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id');
            $table->date('kpi_date');
            $table->string('kpi_period', 20)->default('daily'); // daily, weekly, monthly, yearly
            
            // Inventory KPIs
            $table->decimal('total_inventory_value', 15, 2)->default(0);
            $table->integer('total_items_count')->default(0);
            $table->decimal('inventory_turnover_ratio', 8, 4)->default(0);
            $table->integer('stockout_incidents')->default(0);
            $table->decimal('inventory_accuracy_percentage', 5, 2)->default(0);
            
            // Movement KPIs
            $table->integer('total_receipts')->default(0);
            $table->integer('total_issues')->default(0);
            $table->integer('total_adjustments')->default(0);
            $table->integer('total_transfers')->default(0);
            $table->decimal('receipt_accuracy_percentage', 5, 2)->default(0);
            $table->decimal('issue_accuracy_percentage', 5, 2)->default(0);
            
            // Performance KPIs
            $table->decimal('order_fulfillment_rate', 5, 2)->default(0);
            $table->decimal('average_pick_time_minutes', 8, 2)->default(0);
            $table->decimal('average_put_away_time_minutes', 8, 2)->default(0);
            $table->integer('damaged_items_count')->default(0);
            $table->decimal('damage_rate_percentage', 5, 2)->default(0);
            
            // Utilization KPIs
            $table->decimal('space_utilization_percentage', 5, 2)->default(0);
            $table->integer('active_locations_count')->default(0);
            $table->integer('total_locations_count')->default(0);
            $table->decimal('labor_productivity_score', 8, 2)->default(0);
            
            // Cost KPIs
            $table->decimal('storage_cost_per_unit', 10, 4)->default(0);
            $table->decimal('handling_cost_per_transaction', 10, 4)->default(0);
            $table->decimal('total_operational_cost', 12, 2)->default(0);
            
            // Quality KPIs
            $table->decimal('cycle_count_accuracy', 5, 2)->default(0);
            $table->integer('discrepancy_count')->default(0);
            $table->decimal('customer_satisfaction_score', 3, 2)->default(0);
            
            // Audit fields
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            
            // Indexes
            $table->index('warehouse_id');
            $table->index('kpi_date');
            $table->index(['warehouse_id', 'kpi_date']);
            $table->index(['warehouse_id', 'kpi_period']);
            $table->index(['kpi_date', 'kpi_period']);
            
            // Foreign key constraint
            $table->foreign('warehouse_id')->references('id')->on('wm_warehouse')->onDelete('cascade');
            
            // Unique constraint to prevent duplicate entries
            $table->unique(['warehouse_id', 'kpi_date', 'kpi_period'], 'unique_warehouse_kpi_date_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wm_warehouse_kpi');
    }
};
