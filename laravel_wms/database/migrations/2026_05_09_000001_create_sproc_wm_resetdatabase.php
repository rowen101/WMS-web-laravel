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
        // Drop the procedure if it exists
        DB::statement("DROP PROCEDURE IF EXISTS sproc_wm_resetdatabase");

        // Create stored procedure for resetting warehouse data (MySQL version)
        DB::statement("
            CREATE PROCEDURE sproc_wm_resetdatabase(
                IN p_warehouse INT,
                IN p_resettype INT,
                IN p_user VARCHAR(20)
            )
            BEGIN
                -- p_resettype options:
                -- 1 = all warehouse transactions
                -- 2 = all warehouses including managed data
                -- 3 = current warehouse transactions only
                -- 4 = current warehouse including locations data

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                START TRANSACTION;

                IF p_resettype = 1 THEN
                    TRUNCATE TABLE wm_label;
                    TRUNCATE TABLE wm_inventory;
                    TRUNCATE TABLE wm_movement;
                    TRUNCATE TABLE wm_movementhistory;
                    TRUNCATE TABLE wm_dispatchdetail;
                    TRUNCATE TABLE wm_dispatchplan;
                    TRUNCATE TABLE wm_picklist;
                    DELETE FROM wm_dispatchheader;
                    ALTER TABLE wm_dispatchheader AUTO_INCREMENT = 1;
                    TRUNCATE TABLE wm_issuancedetail;
                    DELETE FROM wm_issuanceheader;
                    ALTER TABLE wm_issuanceheader AUTO_INCREMENT = 1;
                    TRUNCATE TABLE wm_receiptdetail;
                    DELETE FROM wm_receiptheader;
                    ALTER TABLE wm_receiptheader AUTO_INCREMENT = 1;
                    TRUNCATE TABLE wm_podetail;
                    DELETE FROM wm_poheader;
                    ALTER TABLE wm_poheader AUTO_INCREMENT = 1;

                    -- Log the reset action
                    INSERT INTO core_audittrail (LogDateTime, LogTransaction, LogUser, CompName, RecID)
                    VALUES (NOW(), 'RESET_DATABASE_TYPE_1', p_user, 'ALL_WAREHOUSES', p_warehouse);

                ELSEIF p_resettype = 2 THEN
                    TRUNCATE TABLE wm_label;
                    TRUNCATE TABLE wm_inventory;
                    TRUNCATE TABLE wm_movement;
                    TRUNCATE TABLE wm_movementhistory;
                    TRUNCATE TABLE wm_dispatchdetail;
                    TRUNCATE TABLE wm_dispatchplan;
                    TRUNCATE TABLE wm_picklist;
                    DELETE FROM wm_dispatchheader;
                    ALTER TABLE wm_dispatchheader AUTO_INCREMENT = 1;
                    TRUNCATE TABLE wm_issuancedetail;
                    DELETE FROM wm_issuanceheader;
                    ALTER TABLE wm_issuanceheader AUTO_INCREMENT = 1;
                    TRUNCATE TABLE wm_receiptdetail;
                    DELETE FROM wm_receiptheader;
                    ALTER TABLE wm_receiptheader AUTO_INCREMENT = 1;
                    TRUNCATE TABLE wm_podetail;
                    DELETE FROM wm_poheader;
                    ALTER TABLE wm_poheader AUTO_INCREMENT = 1;
                    DELETE FROM wm_location;
                    ALTER TABLE wm_location AUTO_INCREMENT = 1;
                    DELETE FROM wm_itemmaster;
                    ALTER TABLE wm_itemmaster AUTO_INCREMENT = 1;

                    -- Log the reset action
                    INSERT INTO core_audittrail (LogDateTime, LogTransaction, LogUser, CompName, RecID)
                    VALUES (NOW(), 'RESET_DATABASE_TYPE_2', p_user, 'ALL_DATA_ALL_WAREHOUSES', p_warehouse);

                ELSEIF p_resettype = 3 THEN
                    DELETE FROM wm_label WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_inventory WHERE EXISTS (SELECT id FROM wm_location WHERE id = location_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_movement WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_movementhistory WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_dispatchdetail WHERE EXISTS (SELECT id FROM wm_dispatchheader WHERE id = dispatchheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_dispatchplan WHERE EXISTS (SELECT id FROM wm_dispatchheader WHERE id = dispatchheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_picklist WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_dispatchheader WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_issuancedetail WHERE EXISTS (SELECT id FROM wm_issuanceheader WHERE id = issuanceheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_issuanceheader WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_receiptdetail WHERE EXISTS (SELECT id FROM wm_receiptheader WHERE id = receiptheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_receiptheader WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_podetail WHERE EXISTS (SELECT id FROM wm_poheader WHERE id = poheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_poheader WHERE warehouse_id = p_warehouse;

                    -- Log the reset action
                    INSERT INTO core_audittrail (LogDateTime, LogTransaction, LogUser, CompName, RecID)
                    VALUES (NOW(), 'RESET_DATABASE_TYPE_3', p_user, 'WAREHOUSE_TRANSACTIONS', p_warehouse);

                ELSEIF p_resettype = 4 THEN
                    DELETE FROM wm_label WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_inventory WHERE EXISTS (SELECT id FROM wm_location WHERE id = location_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_movement WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_movementhistory WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_dispatchdetail WHERE EXISTS (SELECT id FROM wm_dispatchheader WHERE id = dispatchheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_dispatchplan WHERE EXISTS (SELECT id FROM wm_dispatchheader WHERE id = dispatchheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_picklist WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_dispatchheader WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_issuancedetail WHERE EXISTS (SELECT id FROM wm_issuanceheader WHERE id = issuanceheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_issuanceheader WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_receiptdetail WHERE EXISTS (SELECT id FROM wm_receiptheader WHERE id = receiptheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_receiptheader WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_podetail WHERE EXISTS (SELECT id FROM wm_poheader WHERE id = poheader_id AND warehouse_id = p_warehouse);
                    DELETE FROM wm_poheader WHERE warehouse_id = p_warehouse;
                    DELETE FROM wm_location WHERE warehouse_id = p_warehouse;

                    -- Log the reset action
                    INSERT INTO core_audittrail (LogDateTime, LogTransaction, LogUser, CompName, RecID)
                    VALUES (NOW(), 'RESET_DATABASE_TYPE_4', p_user, 'WAREHOUSE_ALL_DATA', p_warehouse);
                END IF;

                COMMIT;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP PROCEDURE IF EXISTS sproc_wm_resetdatabase");
    }
};
