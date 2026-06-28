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
            DROP PROCEDURE IF EXISTS sproc_100_wm_movementconfirmation;
        ");

        DB::unprepared("
            CREATE PROCEDURE sproc_100_wm_movementconfirmation(
                IN p_warehouse INT,
    IN p_user VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_movecode VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_labelno VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_destination VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_devicetype VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_movestatus VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN p_total_unitweight DECIMAL(18,2)  -- Changed DICIMAL to DECIMAL and set precision to 18,2
)
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_movement_id INT;
    DECLARE v_warehouse_id INT;
    DECLARE v_inventory_id INT;
    DECLARE v_receiptdetail_id INT;
    DECLARE v_issuancedetail_id INT;
    DECLARE v_issuanceno VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_picklist_id INT;
    DECLARE v_transaction_id INT;
    DECLARE v_itemmaster_id INT;
    DECLARE v_locationfrom_id INT;
    DECLARE v_locationto_id INT;
    DECLARE v_labelfrom_id INT;
    DECLARE v_labelto_id INT;
    DECLARE v_labelnofrom VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_labelnoto VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_movementcode VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_moveqty DECIMAL(18, 3);
    DECLARE v_moveuom VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_moveqtyconfirmed DECIMAL(18, 3);
    DECLARE v_lotnum VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_lotnumconfirmed VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_expirydate DATETIME;
    DECLARE v_manufacturingdate DATETIME;
    DECLARE v_moveupdatetime DATETIME;
    DECLARE v_movedowndatetime DATETIME;
    DECLARE v_movedby VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_inventorystatus CHAR(1) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_remarks VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_status CHAR(1) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_processingtype VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_movementcreatedate DATETIME;
    DECLARE v_movementcreatedby VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_locationfromtype VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_locationtotype VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_currentinventoryqty DECIMAL(18, 3);
    DECLARE v_quantityuom VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_prioritydate DATETIME;
    DECLARE v_itemcode VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_eachqty INT;
    DECLARE v_eachuom VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_qtyperpallet DECIMAL(18,8);
    DECLARE v_inventoryqty DECIMAL(18,8);
    DECLARE v_transdate DATETIME;
    DECLARE v_newinventory_id INT;
    DECLARE v_issuanceheader INT;
    DECLARE v_totalbatchinvqty DECIMAL(18,8);
    DECLARE v_totalbatchinvqtymoved DECIMAL(18,8);
    DECLARE v_message VARCHAR(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE v_rowcount INT DEFAULT 0;
    
    -- Add variable for current total weight
    DECLARE v_current_total_unitweight DECIMAL(18,2);
    DECLARE v_new_total_unitweight DECIMAL(18,2);

    -- Declare cursor for movement data
    DECLARE cur_movementsingle CURSOR FOR
        SELECT
            m.id AS movement_id,
            m.warehouse_id,
            m.inventory_id,
            m.receiptdetail_id,
            m.issuancedetail_id,
            m.issuanceno,
            m.picklist_id,
            m.transaction_id,
            inv.itemmaster_id,
            loc_from.id AS locationfrom_id,
            m.locationto_id,
            inv.label_id AS labelfrom_id,
            m.labelto_id,
            lbl.labelno AS labelnofrom,
            lbl_to.labelno AS labelnoto,
            m.movementcode,
            m.moveqty,
            m.moveuom,
            COALESCE(NULLIF(m.qtyconfirmed, 0), m.moveqty) AS moveqtyconfirmed,
            inv.lotnum,
            COALESCE(m.lotconfirmed, inv.lotnum) AS lotnumconfirmed,
            inv.expirydate,
            inv.manufacturingdate,
            m.moveupdatetime,
            m.movedowndatetime,
            m.movedby,
            inv.status AS inventorystatus,
            lbl.remarks,
            m.status,
            m.processingtype,
            m.created_at AS movementcreatedate,
            m.createdby AS movementcreatedby,
            loc_from.locationtype AS locationfromtype,
            loc_to.locationtype AS locationtotype,
            inv.quantity AS currentinventoryqty,
            inv.quantityuom,
            inv.prioritydate,
            im.itemcode,
            im.eachqtyperhandlingunit,
            im.eachuom,
            im.unitqtyperbatch,
            inv.total_unitweight AS current_total_unitweight  -- Add total_unitweigh from inventory
        FROM wm_movement m
        INNER JOIN wm_location loc_to ON m.locationto_id = loc_to.id
        INNER JOIN wm_inventory inv ON m.inventory_id = inv.id
        INNER JOIN wm_label lbl ON inv.label_id = lbl.id
        INNER JOIN wm_itemmaster im ON inv.itemmaster_id = im.id
        INNER JOIN wm_location loc_from ON inv.location_id = loc_from.id
        LEFT JOIN wm_label lbl_to ON lbl_to.id = m.labelto_id
        WHERE m.status NOT IN ('X', 'C')
        AND lbl.warehouse_id = p_warehouse
        AND m.movementcode = p_movecode
        AND lbl.labelno = p_labelno
        AND loc_to.loccode = p_destination;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        -- Get error details
        GET DIAGNOSTICS CONDITION 1
        @sqlstate = RETURNED_SQLSTATE,
        @errno = MYSQL_ERRNO,
        @text = MESSAGE_TEXT;

        SET v_message = CONCAT('Error ', @errno, ': ', @text);

        -- Rollback transaction
        ROLLBACK;

        -- Re-signal the error
        RESIGNAL SET MESSAGE_TEXT = v_message;
    END;

    SET v_transdate = NOW();
    SET v_message = 'SUCCESS';

    -- Count rows to process
    SELECT COUNT(*) INTO v_rowcount
    FROM wm_movement m
    INNER JOIN wm_location loc_to ON m.locationto_id = loc_to.id
    INNER JOIN wm_inventory inv ON m.inventory_id = inv.id
    INNER JOIN wm_label lbl ON inv.label_id = lbl.id
    WHERE m.status NOT IN ('X', 'C')
    AND lbl.warehouse_id = p_warehouse
    AND m.movementcode = p_movecode
    AND lbl.labelno = p_labelno
    AND loc_to.loccode = p_destination;

    IF v_rowcount = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No pending movements found for the given criteria';
    END IF;

    OPEN cur_movementsingle;

    read_loop: LOOP
        FETCH cur_movementsingle INTO
            v_movement_id,
            v_warehouse_id,
            v_inventory_id,
            v_receiptdetail_id,
            v_issuancedetail_id,
            v_issuanceno,
            v_picklist_id,
            v_transaction_id,
            v_itemmaster_id,
            v_locationfrom_id,
            v_locationto_id,
            v_labelfrom_id,
            v_labelto_id,
            v_labelnofrom,
            v_labelnoto,
            v_movementcode,
            v_moveqty,
            v_moveuom,
            v_moveqtyconfirmed,
            v_lotnum,
            v_lotnumconfirmed,
            v_expirydate,
            v_manufacturingdate,
            v_moveupdatetime,
            v_movedowndatetime,
            v_movedby,
            v_inventorystatus,
            v_remarks,
            v_status,
            v_processingtype,
            v_movementcreatedate,
            v_movementcreatedby,
            v_locationfromtype,
            v_locationtotype,
            v_currentinventoryqty,
            v_quantityuom,
            v_prioritydate,
            v_itemcode,
            v_eachqty,
            v_eachuom,
            v_qtyperpallet,
            v_current_total_unitweight;  -- Fetch the current total weight

        IF done THEN
            LEAVE read_loop;
        END IF;

        SET v_newinventory_id = 0;
        SET v_inventoryqty = v_moveqtyconfirmed;
        
        -- Calculate new total weight by subtracting p_total_unitweight from current total weight
        SET v_new_total_unitweight = v_current_total_unitweight - p_total_unitweight;

        START TRANSACTION;

        IF v_labelto_id = 0 THEN
            -- Calculate total batch inventory quantity
            SELECT COALESCE(SUM(inv.quantity), 0) INTO v_totalbatchinvqty
            FROM wm_inventory inv
            WHERE inv.label_id = v_labelfrom_id;

            -- Calculate total batch inventory moved quantity
            SELECT COALESCE(SUM(mov.moveqty), 0) +
                   COALESCE(SUM(inv2.quantity), 0) INTO v_totalbatchinvqtymoved
            FROM wm_movement mov
            INNER JOIN wm_inventory inv2 ON inv2.id = mov.inventory_id
            WHERE mov.locationto_id = v_locationto_id
            AND inv2.itemmaster_id = v_itemmaster_id
            AND inv2.lotnum = v_lotnum;

            IF v_totalbatchinvqty > v_moveqtyconfirmed OR v_totalbatchinvqty > v_totalbatchinvqtymoved THEN
                IF v_labelto_id = 0 AND (p_movecode = 'ST' OR p_movecode = 'SR') THEN
                    SET v_labelnoto = CONCAT(CAST(v_labelfrom_id AS CHAR), '-', CAST(v_movement_id AS CHAR));

                    INSERT INTO wm_label (
                        warehouse_id,
                        lastmovement_id,
                        labelno,
                        referenceno,
                        labeltype,
                        remarks,
                        islock,
                        isvirtual,
                        printcount,
                        issysdefault,
                        createdby,
                        created_at
                    ) VALUES (
                        v_warehouse_id,
                        v_movement_id,
                        v_labelnoto,
                        NULL,
                        'GI',
                        'Auto created',
                        0,
                        0,
                        0,
                        1,
                        p_user,
                        v_transdate
                    );

                    SET v_labelto_id = LAST_INSERT_ID();
                END IF;
            ELSE
                IF v_labelto_id = 0 THEN
                    SET v_labelto_id = v_labelfrom_id;
                    SET v_labelnoto = v_labelnofrom;
                END IF;
            END IF;
        END IF;

        IF v_currentinventoryqty > v_moveqtyconfirmed THEN
            -- Insert new inventory with the new total weight
            INSERT INTO wm_inventory (
                warehouse_id,
                location_id,
                label_id,
                receiptdetail_id,
                issuancedetail_id,
                itemmaster_id,
                lastmovement_id,
                quantity,
                quantityuom,
                prioritydate,
                expirydate,
                manufacturingdate,
                lotnum,
                recordsource,
                status,
                quantityposted,
                total_unitweight,  -- Add total_unitweigh
                createdby,
                created_at
            ) VALUES (
                p_warehouse,
                v_locationto_id,
                v_labelto_id,
                v_receiptdetail_id,
                v_issuancedetail_id,
                v_itemmaster_id,
                v_movement_id,
                v_inventoryqty,
                v_moveuom,
                v_prioritydate,
                v_expirydate,
                v_manufacturingdate,
                v_lotnum,
                v_inventory_id,
                v_inventorystatus,
                0,
                p_total_unitweight,  -- Use the calculated new total weight
                p_user,
                v_transdate
            );

            SET v_newinventory_id = LAST_INSERT_ID();

            -- Update existing inventory - subtract quantity AND total weight
            UPDATE wm_inventory
            SET quantity = quantity - v_moveqtyconfirmed,
                total_unitweight = v_new_total_unitweight,  -- Update total weight
                updatedby = p_user,
                updated_at = v_transdate
            WHERE id = v_inventory_id;
            
        ELSEIF v_currentinventoryqty = v_moveqtyconfirmed THEN
            -- Update inventory - move to new location and update weight
            UPDATE wm_inventory
            SET location_id = v_locationto_id,
                label_id = v_labelto_id,
                issuancedetail_id = v_issuancedetail_id,
                quantity = v_inventoryqty,
                quantityuom = v_moveuom,
                lastmovement_id = v_movement_id,
                total_unitweight = v_new_total_unitweight,  -- Update total weight
                updatedby = p_user,
                updated_at = v_transdate
            WHERE id = v_inventory_id;

            -- Update label
            IF v_totalbatchinvqty = v_currentinventoryqty THEN
                UPDATE wm_label
                SET islock = 0,
                    lastmovement_id = v_movement_id,
                    labeltype = CASE
                        WHEN p_movecode = 'SI' AND issysdefault = 0 THEN 'SI'
                        ELSE labeltype
                    END,
                    updatedby = p_user,
                    updated_at = v_transdate
                WHERE id = v_labelfrom_id;
            END IF;
        END IF;

        IF p_movecode = 'SI' THEN
            -- Get issuance header
            SELECT COALESCE(h.id, 0) INTO v_issuanceheader
            FROM wm_issuanceheader h
            INNER JOIN wm_issuancedetail d ON d.issuanceheader_id = h.id
            WHERE h.status = 'O'
            LIMIT 1;

            IF v_issuanceheader > 0 THEN
                UPDATE wm_issuanceheader
                SET status = 'P',
                    updatedby = p_user,
                    updated_at = v_transdate
                WHERE id = v_issuanceheader;
            END IF;
        END IF;

        IF p_movestatus = 'X' THEN
            SET v_status = 'X';
            SET v_moveqtyconfirmed = 0;
            SET v_lotnumconfirmed = '';

            UPDATE wm_label
            SET islock = 0
            WHERE id = v_labelfrom_id;
        END IF;

        -- Create movement history
        IF v_newinventory_id = 0 THEN
            SET v_newinventory_id = v_inventory_id;
        END IF;

        INSERT INTO wm_movementhistory (
            movement_id,
            warehouse_id,
            inventory_id,
            inventoryfrom_id,
            receiptdetail_id,
            issuancedetail_id,
            picklist_id,
            transaction_id,
            itemmaster_id,
            locationfrom_id,
            locationto_id,
            labelfrom_id,
            labelto_id,
            labelnofrom,
            labelnoto,
            movementcode,
            moveqty,
            moveuom,
            moveqtyconfirmed,
            lotnum,
            lotnumconfirmed,
            expirydate,
            manufacturingdate,
            moveupdatetime,
            movedowndatetime,
            movedby,
            inventorystatus,
            remarks,
            total_unitweight,
            status,
            processingtype,
            movementcreatedate,
            movementcreatedby,
            createdby,
            created_at
        ) VALUES (
            v_movement_id,
            v_warehouse_id,
            v_newinventory_id,
            v_inventory_id,
            v_receiptdetail_id,
            v_issuancedetail_id,
            v_picklist_id,
            v_transaction_id,
            v_itemmaster_id,
            v_locationfrom_id,
            v_locationto_id,
            v_labelfrom_id,
            v_labelto_id,
            v_labelnofrom,
            v_labelnoto,
            v_movementcode,
            v_moveqty,
            v_moveuom,
            v_moveqtyconfirmed,
            v_lotnum,
            v_lotnumconfirmed,
            v_expirydate,
            v_manufacturingdate,
            COALESCE(v_moveupdatetime, v_movedowndatetime, v_transdate),
            COALESCE(v_movedowndatetime, v_moveupdatetime, v_transdate),
            v_movedby,
            v_inventorystatus,
            v_remarks,
            v_new_total_unitweight,
            v_status,
            CONCAT(v_processingtype, '-', p_devicetype),
            v_movementcreatedate,
            v_movementcreatedby,
            p_user,
            v_transdate
        );

        -- Delete the movement record
        DELETE FROM wm_movement WHERE id = v_movement_id;

        COMMIT;
    END LOOP;

    CLOSE cur_movementsingle;

    -- Update Picklist Status
    UPDATE wm_picklist pl
    SET pl.status = 'C',
        pl.updated_at = v_transdate,
        pl.updatedby = p_user
    WHERE pl.id = v_picklist_id
    AND pl.status = 'O'
    AND NOT EXISTS (
        SELECT 1
        FROM wm_movement m
        WHERE m.picklist_id = pl.id
        AND m.status = 'O'
    );

    SELECT v_message AS result;
END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sproc_100_wm_movementconfirmation");
    }
};
