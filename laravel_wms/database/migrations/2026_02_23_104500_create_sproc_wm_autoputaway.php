<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sproc_wm_autoputaway;
        ");

        DB::unprepared("
            CREATE PROCEDURE sproc_wm_autoputaway(
               IN p_receivinglocationid INT,
    IN p_user VARCHAR(20),
    IN p_warehouse_id INT,
    IN p_inventory_id INT
)
BEGIN
    DECLARE v_receiptdetail_id INT;
    DECLARE v_location_id INT;
    DECLARE v_quantity DECIMAL(18,5);
    DECLARE v_quantityuom VARCHAR(20);
    DECLARE v_itemmaster_id INT;
    DECLARE v_restriction VARCHAR(20);
    DECLARE v_abccode VARCHAR(20);
    DECLARE v_err_message TEXT;
    DECLARE v_transdate DATETIME;


    SET v_transdate = NOW();
    SET v_err_message = 'SUCCESS';

    SELECT
        inv.receiptdetail_id,
        inv.quantity,
        inv.quantityuom,
        inv.itemmaster_id,
        CASE
            WHEN im.stockrestriction = 'M' COLLATE utf8mb4_unicode_ci
                THEN DATE_FORMAT(inv.expirydate, '%Y%m')
            WHEN im.stockrestriction = 'I' COLLATE utf8mb4_unicode_ci
                THEN im.itemcode
            ELSE DATE_FORMAT(inv.expirydate, '%Y%m%d')
        END AS restriction,
        im.abccode
    INTO
        v_receiptdetail_id,
        v_quantity,
        v_quantityuom,
        v_itemmaster_id,
        v_restriction,
        v_abccode
    FROM wm_inventory AS inv
    JOIN wm_itemmaster AS im ON im.id = inv.itemmaster_id
    JOIN wm_location AS loc ON loc.id = inv.location_id
    JOIN wm_label AS lbl ON lbl.id = inv.label_id
    WHERE inv.id = p_inventory_id
      AND lbl.islock != 1
      AND NOT EXISTS (
          SELECT 1
          FROM wm_movement m
          WHERE m.inventory_id = inv.id
      )
    LIMIT 1;

    IF v_itemmaster_id IS NOT NULL THEN
        SET v_location_id = COALESCE(
            (
                SELECT id
                FROM view_wm_location
                WHERE warehouse_id = p_warehouse_id
                  AND locationtype IN ('BULKSTORAGE' COLLATE utf8mb4_unicode_ci,'BULKPICK' COLLATE utf8mb4_unicode_ci)
                  AND putawayorder > 0
                  AND abccode = v_abccode COLLATE utf8mb4_unicode_ci
                  AND isoverflow = 0
                  AND (
                      utilizedqty = 0
                      OR (
                          view_wm_location.itemmaster_id = v_itemmaster_id
                          AND batchcapacity - utilizedqty > 0
                          AND view_wm_location.restriction = v_restriction COLLATE utf8mb4_unicode_ci
                      )
                  )
                ORDER BY locationtype DESC, putawayorder, loccode
                LIMIT 1
            ),
            (
                SELECT id
                FROM view_wm_location
                WHERE warehouse_id = p_warehouse_id
                  AND locationtype IN ('BULKSTORAGE' COLLATE utf8mb4_unicode_ci,'BULKPICK' COLLATE utf8mb4_unicode_ci)
                  AND putawayorder > 0
                  AND isoverflow = 0
                  AND (
                      utilizedqty = 0
                      OR (
                          view_wm_location.itemmaster_id = v_itemmaster_id
                          AND batchcapacity - utilizedqty > 0
                          AND view_wm_location.restriction = v_restriction COLLATE utf8mb4_unicode_ci
                      )
                  )
                ORDER BY locationtype DESC, putawayorder, loccode
                LIMIT 1
            ),
            (
                SELECT id
                FROM view_wm_location
                WHERE warehouse_id = p_warehouse_id
                  AND locationtype IN ('CASEPICK' COLLATE utf8mb4_unicode_ci)
                  AND putawayorder > 0
                  AND abccode = v_abccode COLLATE utf8mb4_unicode_ci
                  AND isoverflow = 0
                  AND (
                      (
                          utilizedqty = 0
                          AND NOT EXISTS (
                              SELECT id
                              FROM wm_itemmaster
                              WHERE caselocation = view_wm_location.loccode COLLATE utf8mb4_unicode_ci
                                AND id <> v_itemmaster_id
                          )
                      )
                      OR (
                          view_wm_location.itemmaster_id = v_itemmaster_id
                          AND batchcapacity - utilizedqty > 0
                          AND view_wm_location.restriction = v_restriction COLLATE utf8mb4_unicode_ci
                      )
                  )
                ORDER BY putawayorder, loccode
                LIMIT 1
            ),
            (
                SELECT id
                FROM view_wm_location
                WHERE warehouse_id = p_warehouse_id
                  AND locationtype IN ('CASEPICK' COLLATE utf8mb4_unicode_ci)
                  AND putawayorder > 0
                  AND isoverflow = 0
                  AND (
                      (
                          utilizedqty = 0
                          AND NOT EXISTS (
                              SELECT id
                              FROM wm_itemmaster
                              WHERE caselocation = view_wm_location.loccode COLLATE utf8mb4_unicode_ci
                                AND id <> v_itemmaster_id
                          )
                      )
                      OR (
                          view_wm_location.itemmaster_id = v_itemmaster_id
                          AND batchcapacity - utilizedqty > 0
                          AND view_wm_location.restriction = v_restriction COLLATE utf8mb4_unicode_ci
                      )
                  )
                ORDER BY putawayorder, loccode
                LIMIT 1
            ),
            (
                SELECT id
                FROM view_wm_location
                WHERE warehouse_id = p_warehouse_id
                  AND locationtype IN ('CASEPICK' COLLATE utf8mb4_unicode_ci)
                  AND putawayorder > 0
                  AND isoverflow = 1
                  AND batchcapacity - utilizedqty > 0
                ORDER BY putawayorder, loccode
                LIMIT 1
            ),
            0
        );

        IF v_location_id > 0 THEN
            INSERT INTO wm_movement (
                warehouse_id,
                inventory_id,
                issuancedetail_id,
                transaction_id,
                picklist_id,
                labelto_id,
                receiptdetail_id,
                locationto_id,
                movementcode,
                moveqty,
                moveuom,
                status,
                processingtype,
                createdby,
                createdate
            ) VALUES (
                p_warehouse_id,
                p_inventory_id,
                0,
                0,
                0,
                0,
                COALESCE(v_receiptdetail_id, 0),
                v_location_id,
                'PA',
                v_quantity,
                v_quantityuom,
                'O',
                'S',
                p_user,
                v_transdate
            );
        END IF;
    END IF;
END
        ");
    }

    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS sproc_wm_autoputaway");
    }
};
