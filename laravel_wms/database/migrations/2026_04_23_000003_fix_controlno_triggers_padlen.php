<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // wm_receiptheader trigger
        if (Schema::hasTable('wm_receiptheader')) {
            DB::unprepared('DROP TRIGGER IF EXISTS trgr_create_receiptno');
            DB::unprepared(<<<'SQL'
CREATE TRIGGER trgr_create_receiptno
BEFORE INSERT ON wm_receiptheader
FOR EACH ROW
BEGIN
    DECLARE v_prefix VARCHAR(10);
    DECLARE v_digit VARCHAR(20);
    DECLARE v_pad_len INT DEFAULT 0;
    DECLARE v_next_id BIGINT DEFAULT 0;

    IF NEW.receiptno IS NULL OR NEW.receiptno = '' OR NEW.receiptno = 'AUTOGENERATE' THEN
        SELECT settingvalue INTO v_prefix
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'RECEIPT'
          AND code = 'CONTROLNOPREFIX'
        LIMIT 1;

        SELECT settingvalue INTO v_digit
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'RECEIPT'
          AND code = 'CONTROLNODIGIT'
        LIMIT 1;

        IF v_digit IS NULL OR v_digit = '' THEN
            SET v_pad_len = 1;
        ELSEIF v_digit REGEXP '^[0-9]+$' THEN
            IF LEFT(v_digit, 1) = '0' THEN
                SET v_pad_len = CHAR_LENGTH(v_digit);
            ELSE
                SET v_pad_len = CAST(v_digit AS UNSIGNED);
            END IF;
        ELSE
            SET v_pad_len = CHAR_LENGTH(v_digit);
        END IF;

        IF v_pad_len IS NULL OR v_pad_len <= 0 THEN
            SET v_pad_len = 1;
        END IF;

        SELECT IFNULL(MAX(id), 0) + 1 INTO v_next_id FROM wm_receiptheader;

        SET NEW.receiptno = CONCAT(IFNULL(v_prefix, ''), LPAD(v_next_id, v_pad_len, '0'));
    END IF;
END
SQL);
        }

        // wm_label trigger
        if (Schema::hasTable('wm_label')) {
            DB::unprepared('DROP TRIGGER IF EXISTS trgr_createlabelno');
            DB::unprepared(<<<'SQL'
CREATE TRIGGER trgr_createlabelno
BEFORE INSERT ON wm_label
FOR EACH ROW
BEGIN
    DECLARE v_prefix VARCHAR(10);
    DECLARE v_digit VARCHAR(20);
    DECLARE v_pad_len INT DEFAULT 0;
    DECLARE v_next_id BIGINT DEFAULT 0;

    IF NEW.labelno IS NULL OR NEW.labelno = '' OR NEW.labelno = 'AUTOGENERATE' THEN
        SELECT settingvalue INTO v_prefix
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'LABEL'
          AND code = 'CONTROLNOPREFIX'
        LIMIT 1;

        SELECT settingvalue INTO v_digit
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'LABEL'
          AND code = 'CONTROLNODIGIT'
        LIMIT 1;

        IF v_digit IS NULL OR v_digit = '' THEN
            SET v_pad_len = 1;
        ELSEIF v_digit REGEXP '^[0-9]+$' THEN
            IF LEFT(v_digit, 1) = '0' THEN
                SET v_pad_len = CHAR_LENGTH(v_digit);
            ELSE
                SET v_pad_len = CAST(v_digit AS UNSIGNED);
            END IF;
        ELSE
            SET v_pad_len = CHAR_LENGTH(v_digit);
        END IF;

        IF v_pad_len IS NULL OR v_pad_len <= 0 THEN
            SET v_pad_len = 1;
        END IF;

        SELECT IFNULL(MAX(id), 0) + 1 INTO v_next_id FROM wm_label;

        SET NEW.labelno = CONCAT(IFNULL(v_prefix, ''), LPAD(v_next_id, v_pad_len, '0'));
    END IF;
END
SQL);
        }

        // wm_issuanceheader trigger
        if (Schema::hasTable('wm_issuanceheader')) {
            DB::unprepared('DROP TRIGGER IF EXISTS trgr_create_issuanceno');
            DB::unprepared(<<<'SQL'
CREATE TRIGGER trgr_create_issuanceno
BEFORE INSERT ON wm_issuanceheader
FOR EACH ROW
BEGIN
    DECLARE v_prefix VARCHAR(10);
    DECLARE v_digit VARCHAR(20);
    DECLARE v_pad_len INT DEFAULT 0;
    DECLARE v_next_id BIGINT DEFAULT 0;

    IF NEW.issuanceno IS NULL OR NEW.issuanceno = '' OR NEW.issuanceno = 'AUTOGENERATE' THEN
        SELECT settingvalue INTO v_prefix
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'ISSUANCE'
          AND code = 'CONTROLNOPREFIX'
        LIMIT 1;

        SELECT settingvalue INTO v_digit
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'ISSUANCE'
          AND code = 'CONTROLNODIGIT'
        LIMIT 1;

        IF v_digit IS NULL OR v_digit = '' THEN
            SET v_pad_len = 1;
        ELSEIF v_digit REGEXP '^[0-9]+$' THEN
            IF LEFT(v_digit, 1) = '0' THEN
                SET v_pad_len = CHAR_LENGTH(v_digit);
            ELSE
                SET v_pad_len = CAST(v_digit AS UNSIGNED);
            END IF;
        ELSE
            SET v_pad_len = CHAR_LENGTH(v_digit);
        END IF;

        IF v_pad_len IS NULL OR v_pad_len <= 0 THEN
            SET v_pad_len = 1;
        END IF;

        SELECT IFNULL(MAX(id), 0) + 1 INTO v_next_id FROM wm_issuanceheader;

        SET NEW.issuanceno = CONCAT(IFNULL(v_prefix, ''), LPAD(v_next_id, v_pad_len, '0'));
    END IF;
END
SQL);
        }

        // wm_poheader trigger
        if (Schema::hasTable('wm_poheader')) {
            DB::unprepared('DROP TRIGGER IF EXISTS trgr_create_pono');
            DB::unprepared(<<<'SQL'
CREATE TRIGGER trgr_create_pono
BEFORE INSERT ON wm_poheader
FOR EACH ROW
BEGIN
    DECLARE v_prefix VARCHAR(10);
    DECLARE v_digit VARCHAR(20);
    DECLARE v_pad_len INT DEFAULT 0;
    DECLARE v_next_id BIGINT DEFAULT 0;

    IF NEW.pono IS NULL OR NEW.pono = '' OR NEW.pono = 'AUTOGENERATE' THEN
        SELECT settingvalue INTO v_prefix
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'PURCHASEORDER'
          AND code = 'CONTROLNOPREFIX'
        LIMIT 1;

        SELECT settingvalue INTO v_digit
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'PURCHASEORDER'
          AND code = 'CONTROLNODIGIT'
        LIMIT 1;

        IF v_digit IS NULL OR v_digit = '' THEN
            SET v_pad_len = 1;
        ELSEIF v_digit REGEXP '^[0-9]+$' THEN
            IF LEFT(v_digit, 1) = '0' THEN
                SET v_pad_len = CHAR_LENGTH(v_digit);
            ELSE
                SET v_pad_len = CAST(v_digit AS UNSIGNED);
            END IF;
        ELSE
            SET v_pad_len = CHAR_LENGTH(v_digit);
        END IF;

        IF v_pad_len IS NULL OR v_pad_len <= 0 THEN
            SET v_pad_len = 1;
        END IF;

        SELECT IFNULL(MAX(id), 0) + 1 INTO v_next_id FROM wm_poheader;

        SET NEW.pono = CONCAT(IFNULL(v_prefix, ''), LPAD(v_next_id, v_pad_len, '0'));
    END IF;
END
SQL);
        }

        // wm_dispatchheader trigger
        if (Schema::hasTable('wm_dispatchheader')) {
            DB::unprepared('DROP TRIGGER IF EXISTS trgr_create_dispatchno');
            DB::unprepared(<<<'SQL'
CREATE TRIGGER trgr_create_dispatchno
BEFORE INSERT ON wm_dispatchheader
FOR EACH ROW
BEGIN
    DECLARE v_prefix VARCHAR(10);
    DECLARE v_digit VARCHAR(20);
    DECLARE v_pad_len INT DEFAULT 0;
    DECLARE v_next_id BIGINT DEFAULT 0;

    IF NEW.dispatchno IS NULL OR NEW.dispatchno = '' OR NEW.dispatchno = 'AUTOGENERATE' THEN
        SELECT settingvalue INTO v_prefix
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'DISPATCH'
          AND code = 'CONTROLNOPREFIX'
        LIMIT 1;

        SELECT settingvalue INTO v_digit
        FROM wm_warehousesetting
        WHERE warehouse_id = NEW.warehouse_id
          AND groupcode = 'DISPATCH'
          AND code = 'CONTROLNODIGIT'
        LIMIT 1;

        IF v_digit IS NULL OR v_digit = '' THEN
            SET v_pad_len = 1;
        ELSEIF v_digit REGEXP '^[0-9]+$' THEN
            IF LEFT(v_digit, 1) = '0' THEN
                SET v_pad_len = CHAR_LENGTH(v_digit);
            ELSE
                SET v_pad_len = CAST(v_digit AS UNSIGNED);
            END IF;
        ELSE
            SET v_pad_len = CHAR_LENGTH(v_digit);
        END IF;

        IF v_pad_len IS NULL OR v_pad_len <= 0 THEN
            SET v_pad_len = 1;
        END IF;

        SELECT IFNULL(MAX(id), 0) + 1 INTO v_next_id FROM wm_dispatchheader;

        SET NEW.dispatchno = CONCAT(IFNULL(v_prefix, ''), LPAD(v_next_id, v_pad_len, '0'));
    END IF;
END
SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trgr_create_receiptno');
        DB::unprepared('DROP TRIGGER IF EXISTS trgr_createlabelno');
        DB::unprepared('DROP TRIGGER IF EXISTS trgr_create_issuanceno');
        DB::unprepared('DROP TRIGGER IF EXISTS trgr_create_pono');
        DB::unprepared('DROP TRIGGER IF EXISTS trgr_create_dispatchno');
    }
};
