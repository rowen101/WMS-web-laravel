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
      DB::unprepared("
            DROP PROCEDURE IF EXISTS sproc_100_confirm_receipt;
        ");

        DB::unprepared("
            CREATE PROCEDURE sproc_100_confirm_receipt(
                    IN p_movement_id INT,
    IN p_receiptdetail_id INT,
    IN p_warehouse_id INT,
    IN p_receiptno VARCHAR(50),
    IN p_itemcode VARCHAR(50),
    IN p_qtyreceived DECIMAL(18, 8),
    IN p_qtyconfirmed DECIMAL(18, 8),
    IN p_qtyuom VARCHAR(50),
    IN p_lotnum VARCHAR(50),
    IN p_expirydate DATETIME,
    IN p_manufacturingdate DATETIME,
    IN p_createdby VARCHAR(50),
    IN p_created_at DATETIME,
    IN p_loccode VARCHAR(50),
    IN p_remarks VARCHAR(50),
    IN p_pallet_id INT
)
BEGIN
    DECLARE v_locationto_id INT DEFAULT NULL;
    DECLARE v_movedatetime DATETIME DEFAULT NULL;
    DECLARE v_ItemMaster_Id INT DEFAULT NULL;
    DECLARE v_label_id INT DEFAULT NULL;
    DECLARE v_batchno VARCHAR(10) DEFAULT NULL;
    DECLARE v_inventoryfrom_id INT DEFAULT NULL;
    DECLARE v_tagid INT DEFAULT NULL;
    DECLARE v_tagno VARCHAR(10) DEFAULT NULL;
    DECLARE v_receiptheader_id INT DEFAULT NULL;
    DECLARE v_total_details INT DEFAULT 0;
    DECLARE v_inventory_id INT DEFAULT NULL;
    DECLARE v_last_movement_id INT DEFAULT NULL;
    DECLARE v_user_id INT DEFAULT NULL;
    DECLARE v_printer_id INT DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    -- Set consistent collation for the session
    SET collation_connection = 'utf8mb4_unicode_ci';

    START TRANSACTION;

    -- Get user_id
    SELECT id INTO v_user_id
    FROM core_users
    WHERE name COLLATE utf8mb4_unicode_ci = p_createdby COLLATE utf8mb4_unicode_ci
    LIMIT 1;

    -- Get printer_id
    SELECT printer_id INTO v_printer_id
    FROM wm_printeruser
    WHERE user_id = v_user_id
    LIMIT 1;

    -- Get ItemMaster_Id
    SELECT id INTO v_ItemMaster_Id
    FROM wm_itemmaster
    WHERE ItemCode COLLATE utf8mb4_unicode_ci = p_itemcode COLLATE utf8mb4_unicode_ci
    LIMIT 1;

    IF v_ItemMaster_Id IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'ItemMaster not found for the given item code';
    END IF;

    -- Get movement details
    SELECT createdate INTO v_movedatetime
    FROM wm_movement
    WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
    LIMIT 1;

    SELECT locationto_id INTO v_locationto_id
    FROM wm_movement
    WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
    LIMIT 1;

    SELECT COALESCE(inventory_id, 0) INTO v_inventoryfrom_id
    FROM wm_movement
    WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
    LIMIT 1;

    -- Get receiptheader_id from movement
    SELECT d.receiptheader_id INTO v_receiptheader_id
    FROM wm_movement m
    INNER JOIN wm_receiptdetail d ON m.receiptdetail_id = d.id
    WHERE m.id = p_movement_id
    LIMIT 1;

    IF v_locationto_id IS NULL THEN
        SET v_locationto_id = 0;
    END IF;

    -- Insert into wm_label
    INSERT INTO wm_label(
        warehouse_id, lastmovement_id, referenceno, labeltype, remarks, islock, isvirtual,
        printcount, issysdefault, printerId, createdby, created_at
    )
    VALUES (
        p_warehouse_id, p_movement_id, p_receiptno, 'GI', p_remarks, 0, 0,
        0, 0, v_printer_id, p_createdby, p_created_at
    );

      -- Get the generated label_id
    SET v_label_id = LAST_INSERT_ID();
    
    -- Check if label was inserted successfully
    IF v_label_id IS NULL OR v_label_id = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Failed to create label record';
    END IF;

    -- Insert into wm_inventory
    INSERT INTO wm_inventory (
        warehouse_id, location_id, label_id, receiptdetail_id, issuancedetail_id, itemmaster_id,
        lastmovement_id, quantity, quantityuom, prioritydate, expirydate, manufacturingdate, lotnum,
        recordsource, status, cyclecountqty, pallet_id, createdby, created_at
    )
    VALUES (
        p_warehouse_id, v_locationto_id, v_label_id, p_receiptdetail_id, 0, v_ItemMaster_Id,
        p_movement_id, p_qtyconfirmed, p_qtyuom, NOW(), p_expirydate, p_manufacturingdate, p_lotnum,
        0, 'G', 0, p_pallet_id, p_createdby, p_created_at
    );

    SET v_inventory_id = LAST_INSERT_ID();

    -- Insert into wm_movementhistory
    INSERT INTO wm_movementhistory (
        movement_id, warehouse_id, inventory_id, inventoryfrom_id, receiptdetail_id, issuancedetail_id,
        picklist_id, transaction_id, itemmaster_id, locationfrom_id, locationto_id, labelfrom_id, labelto_id,
        labelnofrom, labelnoto, movementcode, moveqty, moveuom, moveqtyconfirmed, lotnum, lotnumconfirmed,
        expirydate, manufacturingdate, moveupdatetime, movedowndatetime, movedby, inventorystatus, remarks,
        status, processingtype, movementcreatedate, movementcreatedby, pallet_id, createdby, created_at
    )
    VALUES (
        p_movement_id, p_warehouse_id, v_inventory_id, v_inventoryfrom_id, p_receiptdetail_id, 0,
        0, 0, v_ItemMaster_Id, v_locationto_id, v_locationto_id, 0, v_label_id,
        '', '', 'RR', p_qtyreceived, p_qtyuom, p_qtyconfirmed, p_lotnum, p_lotnum,
        p_expirydate, p_manufacturingdate, v_movedatetime, v_movedatetime, p_createdby, 'G', '',
        'C', 'MPC', p_created_at, p_createdby, p_pallet_id, p_createdby, p_created_at
    );

    -- FIXED: Insert or Update receiptdetail based on existence
    IF EXISTS (SELECT 1 FROM wm_receiptdetail WHERE id = p_receiptdetail_id) THEN
        -- Update existing record
        UPDATE wm_receiptdetail
        SET qtyconfirmed = qtyconfirmed + p_qtyconfirmed,
            qtyreceived = qtyreceived + p_qtyreceived,
            updated_at = p_created_at
        WHERE id = p_receiptdetail_id;
    ELSE
        -- Insert new record
        INSERT INTO wm_receiptdetail (
            receiptheader_id, itemmaster_id, itemcode, itemdescription, qtyordered,
            qtyreceived, qtyconfirmed, qtyuom, unitprice, lotnum, expirydate,
            manufacturingdate, status, created_at
        )
        VALUES (
            v_receiptheader_id,
            v_ItemMaster_Id,
            p_itemcode,
            (SELECT description FROM wm_itemmaster WHERE id = v_ItemMaster_Id),
            0, -- qtyordered (default 0 for new items)
            p_qtyreceived,
            p_qtyconfirmed,
            p_qtyuom,
            0, -- unitprice (you might want to get this from somewhere)
            p_lotnum,
            p_expirydate,
            p_manufacturingdate,
            'G',
            p_created_at
        );
    END IF;

    -- Delete from wm_movement
    DELETE FROM wm_movement
    WHERE id = p_movement_id;

    COMMIT;
END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       DB::unprepared("DROP PROCEDURE IF EXISTS sproc_100_confirm_receipt");
    }


};
