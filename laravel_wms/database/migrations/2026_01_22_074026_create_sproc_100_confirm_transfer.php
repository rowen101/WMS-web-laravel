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
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sproc_100_confirm_transfer;
        ");

        DB::unprepared("
            CREATE PROCEDURE sproc_100_confirm_transfer(
                IN p_movement_id INT,
                IN p_inventory_id INT,
                IN p_warehouse_id INT,
                IN p_itemcode VARCHAR(50),
                IN p_qtyreceived DECIMAL(18, 8),
                IN p_qtyconfirmed DECIMAL(18, 8),
                IN p_qtyuom VARCHAR(50),
                IN p_lotnum VARCHAR(50),
                IN p_expirydate DATETIME,
                IN p_manufacturingdate DATETIME,
                IN p_createdby VARCHAR(50),
                IN p_createdate DATETIME,
                IN p_loccode VARCHAR(50)
            )
            BEGIN
                DECLARE v_receiptno VARCHAR(50) DEFAULT NULL;
                DECLARE v_receiptdetail_id INT DEFAULT NULL;
                DECLARE v_locationto_id INT DEFAULT NULL;
                DECLARE v_movedatetime DATETIME DEFAULT NULL;
                DECLARE v_ItemMaster_Id INT DEFAULT NULL;
                DECLARE v_tagging_id INT DEFAULT NULL;
                DECLARE v_batchno VARCHAR(10) DEFAULT NULL;
                DECLARE v_inventoryfrom_id INT DEFAULT NULL;
                DECLARE v_tagid INT DEFAULT NULL;
                DECLARE v_tagno VARCHAR(10) DEFAULT NULL;
                DECLARE v_picklist_id INT DEFAULT NULL;
                DECLARE v_total_details INT DEFAULT 0;
                DECLARE v_movementcode VARCHAR(10) DEFAULT NULL;

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                START TRANSACTION;

                -- Fetch picklist_id
                SELECT picklist_id INTO v_picklist_id
                FROM wm_movement
                WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
                LIMIT 1;

                -- Fetch movementcode
                SELECT movementcode INTO v_movementcode
                FROM wm_movement
                WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
                LIMIT 1;

                -- Fetch receiptdetail_id from inventory
                SELECT receiptdetail_id INTO v_receiptdetail_id
                FROM wm_inventory iv
                WHERE iv.id = p_inventory_id
                  AND iv.status = 'G'
                LIMIT 1;

                -- Fetch Receiptno
                SELECT rh.receiptno INTO v_receiptno
                FROM wm_receiptheader rh
                LEFT JOIN wm_receiptdetail rd ON rh.id = rd.receiptheader_id
                WHERE rd.id = v_receiptdetail_id
                LIMIT 1;

                -- Fetch ItemMaster_Id
                SELECT id INTO v_ItemMaster_Id
                FROM wm_ItemMaster
                WHERE ItemCode = p_itemcode
                LIMIT 1;

                IF v_ItemMaster_Id IS NULL THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'ItemMaster not found for the given item code';
                END IF;

                -- Fetch move datetime
                SELECT createdate INTO v_movedatetime
                FROM wm_movement
                WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
                LIMIT 1;

                -- Fetch locationto_id
                SELECT locationto_id INTO v_locationto_id
                FROM wm_movement
                WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
                LIMIT 1;

                -- Provide a default value for inventoryfrom_id if it's NULL
                SELECT COALESCE(inventory_id, 0) INTO v_inventoryfrom_id
                FROM wm_movement
                WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
                LIMIT 1;

                -- Handle NULL values for locationto_id and receiptdetail_id
                IF v_locationto_id IS NULL THEN
                    SET v_locationto_id = 0;
                END IF;

                IF v_receiptdetail_id IS NULL OR v_receiptdetail_id = 0 THEN
                    SET v_receiptdetail_id = 0;
                END IF;

                -- Fetch tagging_id
                SELECT labelto_id INTO v_tagging_id
                FROM wm_movement
                WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
                LIMIT 1;

                -- Update wm_label if it exists
                IF v_receiptno IS NOT NULL AND EXISTS (SELECT 1 FROM wm_label WHERE referenceno = v_receiptno AND warehouse_id = p_warehouse_id) THEN
                    -- Update wm_label if it exists
                    UPDATE wm_label
                    SET lastmovement_id = p_movement_id,
                        labeltype = 'GI',
                        remarks = '',
                        islock = 0,
                        isvirtual = 0,
                        printcount = 1,
                        issysdefault = 0,
                        printerId = 0,
                        createdby = p_createdby,
                        createdate = p_createdate
                    WHERE referenceno = v_receiptno AND warehouse_id = p_warehouse_id;

                    -- Get existing tagging ID and batch number
                    SELECT id, labelno INTO v_tagging_id, v_batchno
                    FROM wm_label
                    WHERE referenceno = v_receiptno AND warehouse_id = p_warehouse_id
                    LIMIT 1;
                END IF;

                -- Fetch tag id and number
                SELECT COALESCE(inventory_id, 0) INTO v_tagid
                FROM wm_movement
                WHERE id = p_movement_id AND warehouse_id = p_warehouse_id
                LIMIT 1;

                IF v_receiptno IS NOT NULL THEN
                    SELECT COALESCE(labelno, '0') INTO v_tagno
                    FROM wm_label
                    WHERE referenceno = v_receiptno AND warehouse_id = p_warehouse_id
                    LIMIT 1;
                ELSE
                    SET v_tagno = '0';
                END IF;

                -- Existing inventory update logic
                IF EXISTS (SELECT 1 FROM wm_inventory WHERE id = v_inventoryfrom_id AND warehouse_id = p_warehouse_id) THEN
                    -- Update wm_inventory if it exists
                    UPDATE wm_inventory
                    SET location_id = v_locationto_id,
                        label_id = v_tagging_id,
                        lastmovement_id = p_movement_id,
                        quantity = p_qtyreceived,
                        quantityuom = p_qtyuom,
                        prioritydate = NOW(),
                        expirydate = p_expirydate,
                        manufacturingdate = p_manufacturingdate,
                        lotnum = p_lotnum,
                        status = 'G',
                        quantityposted = p_qtyconfirmed,
                        createdby = p_createdby,
                        createdate = p_createdate
                    WHERE id = v_inventoryfrom_id AND warehouse_id = p_warehouse_id;
                END IF;

                -- Insert into wm_movementhistory
                INSERT INTO wm_movementhistory (
                    movement_id, warehouse_id, inventory_id, inventoryfrom_id, receiptdetail_id, issuancedetail_id,
                    picklist_id, transaction_id, itemmaster_id, locationfrom_id, locationto_id, labelfrom_id, labelto_id,
                    labelnofrom, labelnoto, movementcode, moveqty, moveuom, moveqtyconfirmed, lotnum, lotnumconfirmed,
                    expirydate, manufacturingdate, moveupdatetime, movedowndatetime, movedby, inventorystatus, remarks,
                    status, processingtype, movementcreatedate, movementcreatedby, createdby, createdate
                )
                VALUES (
                    p_movement_id, p_warehouse_id, v_inventoryfrom_id, 0, v_receiptdetail_id, 0,
                    v_picklist_id, 0, v_ItemMaster_Id, v_locationto_id, 0, v_tagging_id, '',
                    v_tagno, '', v_movementcode, p_qtyreceived, p_qtyuom, p_qtyconfirmed, p_lotnum, p_lotnum,
                    p_expirydate, p_manufacturingdate, v_movedatetime, v_movedatetime, p_createdby, 'G', '',
                    'C', 'MPC', p_createdate, p_createdby, p_createdby, p_createdate
                );

                -- Delete from wm_movement
                DELETE FROM wm_movement
                WHERE id = p_movement_id;

                -- Check if there are any remaining picklist_id entries
                SELECT COUNT(*) INTO v_total_details
                FROM wm_movement m
                INNER JOIN wm_picklist pk ON m.picklist_id = pk.id
                WHERE pk.id = v_picklist_id;

                -- Update wm_picklist status if no more movements exist
                IF v_total_details = 0 AND v_picklist_id IS NOT NULL THEN
                    UPDATE wm_picklist
                    SET status = 'C'
                    WHERE id = v_picklist_id AND warehouse_id = p_warehouse_id;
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
        DB::unprepared("DROP PROCEDURE IF EXISTS sproc_100_confirm_transfer");
    }
};
