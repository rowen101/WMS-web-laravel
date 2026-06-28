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
        // Create AlphaNum function in MySQL
        DB::unprepared("
            DROP FUNCTION IF EXISTS AlphaNum;
            CREATE FUNCTION AlphaNum(input_str TEXT)
            RETURNS TEXT
            READS SQL DATA
            DETERMINISTIC
            BEGIN
                DECLARE result TEXT DEFAULT '';
                DECLARE i INT DEFAULT 1;
                DECLARE char_val CHAR(1);

                IF input_str IS NULL THEN
                    RETURN '';
                END IF;

                WHILE i <= CHAR_LENGTH(input_str) DO
                    SET char_val = SUBSTRING(input_str, i, 1);
                    IF char_val REGEXP '[A-Za-z0-9]' THEN
                        SET result = CONCAT(result, char_val);
                    END IF;
                    SET i = i + 1;
                END WHILE;

                RETURN result;
            END
        ");

        // Create CheckEmployeeExist function in MySQL
        DB::unprepared("
            DROP FUNCTION IF EXISTS CheckEmployeeExist;
            CREATE FUNCTION CheckEmployeeExist(employee_code VARCHAR(50))
            RETURNS INT
            READS SQL DATA
            DETERMINISTIC
            BEGIN
                DECLARE emp_count INT DEFAULT 0;

                IF employee_code IS NULL OR employee_code = '' THEN
                    RETURN 0;
                END IF;

                -- This would check against your actual employee table
                -- For now, just return 1 if employee_code is not empty
                RETURN 1;
            END
        ");

       // Create f_ConvertYWDFormatToDate function
        DB::unprepared("
            DROP FUNCTION IF EXISTS f_ConvertYWDFormatToDate;
            CREATE FUNCTION f_ConvertYWDFormatToDate(ywd_str VARCHAR(10))
            RETURNS DATE
            READS SQL DATA
            DETERMINISTIC
            BEGIN
                DECLARE result_date DATE DEFAULT NULL;
                DECLARE year_val INT;
                DECLARE week_val INT;
                DECLARE day_val INT;

                IF ywd_str IS NULL OR CHAR_LENGTH(ywd_str) < 4 THEN
                    RETURN NULL;
                END IF;

                SET year_val = 2000 + CAST(SUBSTRING(ywd_str, 1, 2) AS UNSIGNED);
                SET week_val = CAST(SUBSTRING(ywd_str, 3, 2) AS UNSIGNED);
                SET day_val = IF(CHAR_LENGTH(ywd_str) >= 5, CAST(SUBSTRING(ywd_str, 5, 1) AS UNSIGNED), 1);

                -- Calculate date from year and week
                SET result_date = DATE_ADD(
                    DATE_ADD(
                        MAKEDATE(year_val, 1),
                        INTERVAL (week_val - 1) WEEK
                    ),
                    INTERVAL (day_val - 1) DAY
                );

                RETURN result_date;
            END
        ");

        // Create sp_GetItemMfgExpiry stored procedure
        DB::unprepared("
            DROP PROCEDURE IF EXISTS sp_GetItemMfgExpiry;

            CREATE PROCEDURE sp_GetItemMfgExpiry(
                IN p_lotno VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_itemcode VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
            )
            BEGIN
                -- [The complete stored procedure code from above goes here]
            END
        ");

        // Create GetMMYY function in MySQL
        DB::unprepared("
            DROP FUNCTION IF EXISTS GetMMYY;
            CREATE FUNCTION GetMMYY(input_date DATETIME)
            RETURNS VARCHAR(4)
            READS SQL DATA
            DETERMINISTIC
            BEGIN
                IF input_date IS NULL THEN
                    RETURN '';
                END IF;

                RETURN CONCAT(
                    LPAD(MONTH(input_date), 2, '0'),
                    RIGHT(YEAR(input_date), 2)
                );
            END
        ");

       // Create f_GetItemMfgExpiry function in MySQL
DB::unprepared("
   DROP FUNCTION IF EXISTS f_GetItemMfgExpiry;

CREATE FUNCTION f_GetItemMfgExpiry(
    p_lotno VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci,
    p_itemcode VARCHAR(20) CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci
)
RETURNS TEXT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_day VARCHAR(3) DEFAULT '';
    DECLARE v_month VARCHAR(3) DEFAULT '';
    DECLARE v_year VARCHAR(4) DEFAULT '';
    DECLARE v_lotformat VARCHAR(20) DEFAULT '';
    DECLARE v_lotformatdate CHAR(1) DEFAULT '';
    DECLARE v_mdate DATETIME DEFAULT NOW();
    DECLARE v_edate DATETIME DEFAULT NOW();
    DECLARE v_shelflifeunit CHAR(1) DEFAULT 'M';
    DECLARE v_shelflife SMALLINT DEFAULT 0;
    DECLARE v_isjulian TINYINT DEFAULT 0;
    DECLARE v_lotdate DATETIME DEFAULT NOW();
    DECLARE v_result TEXT DEFAULT '';

    -- Get item master data (ADDED COLLATE HERE)
    SELECT COALESCE(lotformat, ''), COALESCE(lotformatdate, 'M'),
           COALESCE(shelflifeunit, 'M'), COALESCE(shelflife, 0)
    INTO v_lotformat, v_lotformatdate, v_shelflifeunit, v_shelflife
    FROM wm_itemmaster
    WHERE itemcode = p_itemcode COLLATE utf8mb4_unicode_ci
    LIMIT 1;

    -- Handle YYWWD format
    IF v_lotformat = 'YYWWD' THEN
        SET v_lotdate = f_ConvertYWDFormatToDate(SUBSTRING(p_lotno, LOCATE('YYWWD', v_lotformat), 5));
    ELSE
        -- Get the year
        IF LOCATE('Y', v_lotformat) > 0 THEN
            IF LOCATE('YYYY', v_lotformat) > 0 THEN
                SET v_year = SUBSTRING(p_lotno, LOCATE('YYYY', v_lotformat), 4);
            END IF;

            IF (v_year IS NULL OR v_year = '' OR v_year = '1') AND LOCATE('YYY', v_lotformat) > 0 THEN
                SET v_year = SUBSTRING(p_lotno, LOCATE('YYY', v_lotformat), 3);
            END IF;

            IF (v_year IS NULL OR v_year = '' OR v_year = '1') AND LOCATE('YY', v_lotformat) > 0 THEN
                SET v_year = SUBSTRING(p_lotno, LOCATE('YY', v_lotformat), 2);
            END IF;

            IF (v_year IS NULL OR v_year = '' OR v_year = '1') AND LOCATE('Y', v_lotformat) > 0 THEN
                SET v_year = SUBSTRING(p_lotno, LOCATE('Y', v_lotformat), 1);
            END IF;

            -- Handle 2-digit years
            IF v_year REGEXP '^[0-9]+$' AND CAST(v_year AS UNSIGNED) < 10 THEN
                SET v_year = CAST((FLOOR(YEAR(NOW())/10)*10 + CAST(v_year AS UNSIGNED)) AS CHAR);
            END IF;

            -- Handle non-numeric years (ADDED COLLATE HERE)
            IF NOT (v_year REGEXP '^[0-9]+$') AND v_year IS NOT NULL AND v_year != '' AND v_year != '1' THEN
                SELECT COALESCE(description, CAST(YEAR(NOW()) AS CHAR))
                INTO v_year
                FROM wm_transaction_code
                WHERE transaction_name = 'LOTCODE' AND transaction_key = 'YEAR'
                  AND identitycode = v_year COLLATE utf8mb4_unicode_ci
                LIMIT 1;
            END IF;

            IF v_year IS NULL OR v_year = '' OR v_year = '1' THEN
                SET v_year = CAST(YEAR(NOW()) AS CHAR);
            END IF;
        END IF;

        -- Get the day
        IF LOCATE('D', v_lotformat) > 0 THEN
            IF LOCATE('DDD', v_lotformat) > 0 THEN -- Julian day
                SET v_isjulian = 1;
                SET v_day = SUBSTRING(p_lotno, LOCATE('DDD', v_lotformat), 3);
                IF v_day REGEXP '^[0-9]+$' AND CAST(v_day AS UNSIGNED) > 0 AND CAST(v_day AS UNSIGNED) < 366 THEN
                    SET v_lotdate = DATE_ADD(DATE(CONCAT(v_year, '-01-01')), INTERVAL (CAST(v_day AS UNSIGNED) - 1) DAY);
                END IF;
            ELSE
                IF (v_day IS NULL OR v_day = '' OR v_day = '1') AND LOCATE('DD', v_lotformat) > 0 THEN
                    SET v_day = SUBSTRING(p_lotno, LOCATE('DD', v_lotformat), 2);
                END IF;

                IF (v_day IS NULL OR v_day = '' OR v_day = '1') AND LOCATE('D', v_lotformat) > 0 THEN
                    SET v_day = SUBSTRING(p_lotno, LOCATE('D', v_lotformat), 1);
                END IF;

                IF v_day REGEXP '^[0-9]+$' AND CAST(v_day AS UNSIGNED) > 0 AND CAST(v_day AS UNSIGNED) < 32 THEN
                    SET v_day = LPAD(CAST(v_day AS UNSIGNED), 2, '0');
                END IF;
            END IF;

            -- Handle non-numeric days (ADDED COLLATE HERE)
            IF NOT (v_day REGEXP '^[0-9]+$') AND v_day IS NOT NULL AND v_day != '' AND v_day != '1' THEN
                SELECT COALESCE(description, '01')
                INTO v_day
                FROM wm_transaction_code
                WHERE transaction_name = 'LOTCODE' AND transaction_key = 'DAY'
                  AND identitycode = v_day COLLATE utf8mb4_unicode_ci
                LIMIT 1;
            END IF;
        END IF;

        IF v_day IS NULL OR v_day = '' OR v_day = '1' THEN
            SET v_day = '01';
        END IF;

        -- Get the month (only for non-Julian dates)
        IF v_isjulian = 0 THEN
            IF LOCATE('MMM', v_lotformat) > 0 THEN
                SET v_month = SUBSTRING(p_lotno, LOCATE('MMM', v_lotformat), 3);
            END IF;

            IF (v_month IS NULL OR v_month = '' OR v_month = '1') AND LOCATE('MM', v_lotformat) > 0 THEN
                SET v_month = SUBSTRING(p_lotno, LOCATE('MM', v_lotformat), 2);
            END IF;

            IF (v_month IS NULL OR v_month = '' OR v_month = '1') AND LOCATE('M', v_lotformat) > 0 THEN
                SET v_month = SUBSTRING(p_lotno, LOCATE('M', v_lotformat), 1);
            END IF;

            IF v_month REGEXP '^[0-9]+$' AND CAST(v_month AS UNSIGNED) > 0 AND CAST(v_month AS UNSIGNED) < 13 THEN
                SET v_month = LPAD(CAST(v_month AS UNSIGNED), 2, '0');
            END IF;

            -- Handle non-numeric months (ADDED COLLATE HERE)
            IF NOT (v_month REGEXP '^[0-9]+$') AND v_month IS NOT NULL AND v_month != '' AND v_month != '1' THEN
                SELECT COALESCE(description, '01')
                INTO v_month
                FROM wm_transaction_code
                WHERE transaction_name = 'LOTCODE' AND transaction_key = 'MONTH'
                  AND identitycode = v_month COLLATE utf8mb4_unicode_ci
                LIMIT 1;
            END IF;

            IF v_month IS NULL OR v_month = '' OR v_month = '1' THEN
                SET v_month = '01';
            END IF;

            -- Construct the date
            SET v_lotdate = STR_TO_DATE(CONCAT(v_year, '-', v_month, '-', v_day), '%Y-%m-%d');
        END IF;
    END IF;

    -- Calculate manufacturing and expiry dates based on lot format date type
    IF v_lotformatdate = 'M' THEN
        SET v_mdate = v_lotdate;
        IF v_shelflifeunit = 'D' THEN
            SET v_edate = DATE_ADD(v_mdate, INTERVAL v_shelflife DAY);
        ELSE
            SET v_edate = DATE_ADD(v_mdate, INTERVAL v_shelflife MONTH);
        END IF;
    ELSEIF v_lotformatdate = 'E' THEN
        SET v_edate = v_lotdate;
        IF v_shelflifeunit = 'D' THEN
            SET v_mdate = DATE_SUB(v_edate, INTERVAL v_shelflife DAY);
        ELSE
            SET v_mdate = DATE_SUB(v_edate, INTERVAL v_shelflife MONTH);
        END IF;
    END IF;

    -- If dates are the same, add one month to expiry
    IF v_edate = v_mdate THEN
        SET v_edate = DATE_ADD(v_mdate, INTERVAL 1 MONTH);
    END IF;

   -- Return as JSON string to simulate table return
        SET v_result = CONCAT('{\"MfgDate\":\"', v_mdate, '\",\"ExpDate\":\"', v_edate, '\"}');
        RETURN v_result;

END
");

        // Create helper function to calculate expiry date
        DB::unprepared("
            DROP FUNCTION IF EXISTS f_GetItemExpiryDate;
            CREATE FUNCTION f_GetItemExpiryDate(mfg_date DATE, shelf_life INT)
            RETURNS DATE
            READS SQL DATA
            DETERMINISTIC
            BEGIN
                IF mfg_date IS NULL OR shelf_life IS NULL OR shelf_life <= 0 THEN
                    RETURN NULL;
                END IF;

                RETURN DATE_ADD(mfg_date, INTERVAL shelf_life DAY);
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared("DROP FUNCTION IF EXISTS f_GetItemExpiryDate");
        DB::unprepared("DROP PROCEDURE IF EXISTS f_GetItemMfgExpiry");
        DB::unprepared("DROP FUNCTION IF EXISTS GetMMYY");
        DB::unprepared("DROP FUNCTION IF EXISTS f_ConvertYWDFormatToDate");
        DB::unprepared("DROP FUNCTION IF EXISTS CheckEmployeeExist");
        DB::unprepared("DROP FUNCTION IF EXISTS AlphaNum");
    }
};
