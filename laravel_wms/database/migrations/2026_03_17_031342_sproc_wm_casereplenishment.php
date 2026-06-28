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
            DROP PROCEDURE IF EXISTS sproc_wm_casereplenishment;
        ");

        DB::unprepared("
            CREATE PROCEDURE sproc_wm_casereplenishment(
                IN p_itemmasterid INT,
                IN p_warehouseid INT,
                IN p_user VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
            )
            BEGIN
                DECLARE v_handlinguom VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                DECLARE v_eachuom VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                DECLARE v_eachqtyperhandlingunit INT;
                DECLARE v_unitqtyperbatch INT;
                DECLARE v_maxreplenishmentqty INT;
                DECLARE v_stockrestriction VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                DECLARE v_caseinventory DECIMAL(18,5);
                DECLARE v_bulkinventory DECIMAL(18,5);
                DECLARE v_locationtoid INT;
                DECLARE v_inventory_id INT;
                DECLARE v_location_id INT;
                DECLARE v_receiptdetail_id INT;
                DECLARE v_availableqty DECIMAL(18,5);
                DECLARE v_quantityuom VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                DECLARE v_expirydate DATETIME;
                DECLARE v_mfgdate DATETIME;
                DECLARE v_lotnum VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                DECLARE v_qtytoreplenish INT;
                DECLARE v_salvagedays INT;
                DECLARE v_err_message VARCHAR(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                DECLARE v_transdate DATETIME;
                DECLARE v_rowcount INT DEFAULT 0;
                DECLARE v_movements_created INT DEFAULT 0;
                DECLARE v_transaction_active INT DEFAULT 0;
                DECLARE done INT DEFAULT FALSE;

                -- Declare cursor for replenishment qualified inventory
                DECLARE cur_casereplenishment CURSOR FOR
                    SELECT
                        inv.id AS inventory_id,
                        inv.location_id,
                        inv.receiptdetail_id,
                        (inv.quantity - COALESCE(inv.qtymovementpending, 0)) AS availableqty,
                        inv.quantityuom,
                        inv.expirydate,
                        inv.manufacturingdate,
                        inv.lotnum
                    FROM wm_inventory inv
                    INNER JOIN wm_location loc ON loc.id = inv.location_id
                    WHERE inv.itemmaster_id = p_itemmasterid
                        AND inv.warehouse_id = p_warehouseid
                        AND inv.daystoexpiry > v_salvagedays
                        AND (inv.quantity - COALESCE(inv.qtymovementpending, 0)) > 0
                        AND inv.label_id > 0
                        AND loc.locationtype IN ('BULKPICK', 'BULKSTORAGE')
                    ORDER BY inv.prioritydate ASC, loc.locationtype ASC, loc.loccode ASC, availableqty ASC;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    -- Get error details
                    GET DIAGNOSTICS CONDITION 1
                    @sqlstate = RETURNED_SQLSTATE,
                    @errno = MYSQL_ERRNO,
                    @text = MESSAGE_TEXT;

                    -- Rollback transaction if active
                    IF v_transaction_active = 1 THEN
                        ROLLBACK;
                        SET v_transaction_active = 0;
                    END IF;

                    -- Close cursor if open
                    IF done = FALSE THEN
                        CLOSE cur_casereplenishment;
                    END IF;

                    SET v_err_message = CONCAT('Error ', @errno, ': ', LEFT(@text, 250));

                    -- Log error
                    INSERT INTO wm_syslog (
                        type,
                        module,
                        deviceid,
                        details,
                        createdby,
                        created_at
                    ) VALUES (
                        'ERROR',
                        'CASEPICK REPLENISHMENT',
                        (SELECT HOST_NAME()),
                        CONCAT(v_err_message, ' {',
                               'p_itemmasterid:', CAST(p_itemmasterid AS CHAR(20)),
                               'p_warehouseid:', CAST(p_warehouseid AS CHAR(20)),
                               ', p_user:', p_user, '}'),
                        p_user,
                        NOW()
                    );

                    -- Re-signal the error
                    RESIGNAL SET MESSAGE_TEXT = v_err_message;
                END;

                -- Start transaction and set flag
                START TRANSACTION;
                SET v_transaction_active = 1;

                -- Set transaction date
                SET v_transdate = NOW();
                SET v_err_message = 'SUCCESS';
                SET v_movements_created = 0;

                -- Initialize variables from itemmaster
                SELECT
                    im.handlingunit,
                    im.eachuom,
                    im.eachqtyperhandlingunit,
                    im.unitqtyperbatch,
                    im.maxreplenishmentqty,
                    im.stockrestriction,
                    im.salvagedays,
                    COALESCE((SELECT SUM(inv.quantity)
                             FROM wm_inventory inv
                             INNER JOIN wm_location loc ON loc.id = inv.location_id
                             WHERE inv.itemmaster_id = im.id
                               AND inv.quantityuom = im.handlingunit
                               AND inv.warehouse_id = p_warehouseid
                               AND loc.locationtype = 'CASEPICK'), 0) +
                    COALESCE((SELECT SUM(mov.moveqty)
                             FROM wm_movement mov
                             INNER JOIN wm_inventory inv ON inv.id = mov.inventory_id
                             INNER JOIN wm_location loc ON loc.id = mov.locationto_id
                             WHERE inv.itemmaster_id = im.id
                               AND mov.moveuom = im.handlingunit
                               AND mov.warehouse_id = p_warehouseid
                               AND loc.locationtype = 'CASEPICK'), 0) AS caseinventory,
                    COALESCE((SELECT SUM(inv.quantity)
                             FROM wm_inventory inv
                             INNER JOIN wm_location loc ON loc.id = inv.location_id
                             WHERE inv.itemmaster_id = im.id
                               AND inv.quantityuom = im.handlingunit
                               AND inv.warehouse_id = p_warehouseid
                               AND loc.locationtype IN ('BULKPICK', 'BULKSTORAGE')), 0) AS bulkinventory,
                    COALESCE((SELECT id
                             FROM wm_location
                             WHERE loccode = im.caselocation
                               AND warehouse_id = p_warehouseid), 0) AS locationtoid
                INTO
                    v_handlinguom,
                    v_eachuom,
                    v_eachqtyperhandlingunit,
                    v_unitqtyperbatch,
                    v_maxreplenishmentqty,
                    v_stockrestriction,
                    v_salvagedays,
                    v_caseinventory,
                    v_bulkinventory,
                    v_locationtoid
                FROM wm_itemmaster im
                WHERE im.id = p_itemmasterid
                  AND im.status = 'A'
                  AND im.warehouse_id = p_warehouseid;

                -- Check if item exists
                IF v_handlinguom IS NULL THEN
                    SET v_err_message = CONCAT('Item not found or inactive for ID: ', CAST(p_itemmasterid AS CHAR(20)));
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_err_message;
                END IF;

                -- Find location if not found
                IF v_locationtoid = 0 OR v_locationtoid IS NULL THEN
                    -- Try to find by item association
                    SELECT loc.id INTO v_locationtoid
                    FROM view_wm_location loc
                    WHERE loc.warehouse_id = p_warehouseid
                      AND loc.locationtype = 'CASEPICK'
                      AND loc.itemmaster_id = p_itemmasterid
                    ORDER BY loc.loccode
                    LIMIT 1;

                    -- If still not found, try empty casepick locations
                    IF v_locationtoid = 0 OR v_locationtoid IS NULL THEN
                        SELECT loc.id INTO v_locationtoid
                        FROM view_wm_location loc
                        WHERE loc.warehouse_id = p_warehouseid
                          AND loc.locationtype = 'CASEPICK'
                          AND loc.isoverflow = 0
                          AND loc.utilizedqty = 0
                          AND NOT EXISTS (
                              SELECT 1 FROM wm_itemmaster im2
                              WHERE im2.caselocation = loc.loccode
                                AND im2.id <> p_itemmasterid
                          )
                        ORDER BY loc.loccode
                        LIMIT 1;
                    END IF;

                    -- Finally try overflow locations
                    IF v_locationtoid = 0 OR v_locationtoid IS NULL THEN
                        SELECT loc.id INTO v_locationtoid
                        FROM view_wm_location loc
                        WHERE loc.warehouse_id = p_warehouseid
                          AND loc.locationtype = 'CASEPICK'
                          AND loc.isoverflow = 1
                          AND (loc.batchcapacity - loc.utilizedqty) > 0
                        ORDER BY loc.loccode
                        LIMIT 1;
                    END IF;

                    -- If still no location found, set to 0
                    IF v_locationtoid IS NULL THEN
                        SET v_locationtoid = 0;
                    END IF;
                END IF;

                SET v_qtytoreplenish = v_maxreplenishmentqty - v_caseinventory;

                -- Process replenishment if conditions are met
                IF v_bulkinventory > 0 AND v_qtytoreplenish >= 0 AND v_locationtoid > 0 THEN

                    OPEN cur_casereplenishment;

                    replenishment_loop: LOOP
                        FETCH cur_casereplenishment INTO
                            v_inventory_id,
                            v_location_id,
                            v_receiptdetail_id,
                            v_availableqty,
                            v_quantityuom,
                            v_expirydate,
                            v_mfgdate,
                            v_lotnum;

                        IF done THEN
                            LEAVE replenishment_loop;
                        END IF;

                        -- Exit if no more quantity needed
                        IF v_qtytoreplenish = 0 THEN
                            LEAVE replenishment_loop;
                        END IF;

                        -- Process the replenishment
                        IF v_qtytoreplenish >= v_availableqty THEN
                            -- Insert movement record
                            INSERT INTO wm_movement (
                                warehouse_id,
                                inventory_id,
                                receiptdetail_id,
                                locationto_id,
                                movementcode,
                                moveqty,
                                moveuom,
                                status,
                                processingtype,
                                createdby,
                                created_at
                            ) VALUES (
                                p_warehouseid,
                                v_inventory_id,
                                v_receiptdetail_id,
                                v_locationtoid,
                                'SR',
                                v_availableqty,
                                v_quantityuom,
                                'O',
                                'S',
                                p_user,
                                v_transdate
                            );

                            SET v_qtytoreplenish = v_qtytoreplenish - v_availableqty;
                            SET v_movements_created = v_movements_created + 1;
                        END IF;

                    END LOOP replenishment_loop;

                    CLOSE cur_casereplenishment;
                END IF;

                -- Commit transaction and reset flag
                COMMIT;
                SET v_transaction_active = 0;

                -- Prepare result message
                SET v_err_message = CONCAT(v_err_message, ': with ', v_movements_created,
                                           ' movements for ', v_qtytoreplenish, ' ',
                                           COALESCE(v_handlinguom, ''), ' qty to replenish');

                -- Return result
                SELECT v_err_message AS result;

            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sproc_wm_casereplenishment");
    }
};
