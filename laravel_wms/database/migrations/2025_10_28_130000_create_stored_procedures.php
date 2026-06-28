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
        // Create _AuditTrail stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS _AuditTrail;
            CREATE PROCEDURE _AuditTrail(
                IN LogTransaction VARCHAR(250),
                IN LogUser VARCHAR(50),
                IN CompName VARCHAR(50)
            )
            BEGIN
                INSERT INTO tblAuditTrail (LogDateTime, LogTransaction, LogUser, CompName)
                VALUES (NOW(), LogTransaction, LogUser, CompName);
            END
        ');

       

        // Create GetReceiveItem stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS GetReceiveItem;
            CREATE PROCEDURE GetReceiveItem()
            BEGIN
                SELECT * FROM wm_receiptdetail;
            END
        ');

        // Create GetSubMenus stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS GetSubMenus;
            CREATE PROCEDURE GetSubMenus()
            BEGIN
                SELECT * FROM MenuMaster WHERE ParentID IS NOT NULL;
            END
        ');

        // Create GetUserForms stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS GetUserForms;
            CREATE PROCEDURE GetUserForms(IN UserID VARCHAR(50))
            BEGIN
                SELECT DISTINCT m.* 
                FROM MenuMaster m
                INNER JOIN RoleMenu rm ON m.MenuID = rm.MenuID
                INNER JOIN AppUser u ON rm.RoleID = u.RoleID
                WHERE u.UserID = UserID;
            END
        ');

        // Create GetUserMainMenu stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS GetUserMainMenu;
            CREATE PROCEDURE GetUserMainMenu()
            BEGIN
                SELECT * FROM MenuMaster WHERE ParentID IS NULL;
            END
        ');

        // Create GetUserRights stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS GetUserRights;
            CREATE PROCEDURE GetUserRights(IN userid INT)
            BEGIN
                SELECT ur.*, m.MenuName, m.FormName
                FROM UserRight ur
                INNER JOIN MenuMaster m ON ur.MenuID = m.MenuID
                WHERE ur.UserID = userid;
            END
        ');

        // Create GetUserSubMenu stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS GetUserSubMenu;
            CREATE PROCEDURE GetUserSubMenu()
            BEGIN
                SELECT * FROM MenuMaster WHERE ParentID IS NOT NULL;
            END
        ');

        // Create GetUserWarehouse stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS GetUserWarehouse;
            CREATE PROCEDURE GetUserWarehouse()
            BEGIN
                SELECT * FROM wm_warehouse;
            END
        ');

        // Create GetUserWarehouseRights stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS GetUserWarehouseRights;
            CREATE PROCEDURE GetUserWarehouseRights(IN userid INT)
            BEGIN
                SELECT  
                    uwr.wID,
                    uwr.isAccess as IsActive,
                    w.description,
                    w.code
                FROM    
                    wm_warehouse w
                INNER JOIN 
                    wm_userwarehouseright uwr ON w.id = uwr.wID
                WHERE   
                    uwr.UserID = userid
                ORDER BY 
                    w.id;
            END
        ');

        // Create SetUserRights stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS SetUserRights;
            CREATE PROCEDURE SetUserRights()
            BEGIN
                -- Add SetUserRights logic here
                SELECT 1 as result;
            END
        ');

        // Create sp_AutoAllocateIssuanceDetail stored procedure (simplified for MySQL)
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sp_AutoAllocateIssuanceDetail;
            CREATE PROCEDURE sp_AutoAllocateIssuanceDetail(
                IN issuanceDetailId INT,
                IN warehouseId INT,
                IN userId VARCHAR(50)
            )
            BEGIN
                DECLARE issuanceHeaderId INT;
                DECLARE neededQty DECIMAL(18,2);
                DECLARE remainingQty DECIMAL(18,2);
                DECLARE uom VARCHAR(20);
                DECLARE issuanceNo VARCHAR(50);
                DECLARE itemId INT;
                DECLARE movementCode VARCHAR(20);
                DECLARE locationId INT;
                DECLARE locationType VARCHAR(20);
                DECLARE alreadyAllocatedQty DECIMAL(18,2) DEFAULT 0;
                
                -- Get basic issuance information
                SELECT 
                    d.issuanceheader_id,
                    d.qtyordered,
                    d.qtyordered,
                    d.qtyuom,
                    h.issuanceno,
                    d.itemmaster_id
                INTO issuanceHeaderId, neededQty, remainingQty, uom, issuanceNo, itemId
                FROM wm_issuancedetail d
                JOIN wm_issuanceheader h ON d.issuanceheader_id = h.id
                WHERE d.id = issuanceDetailId;
                
                -- Get movement code
                SET movementCode = \'SI\';
                
                -- Get shipping location
                SELECT id, locationtype 
                INTO locationId, locationType
                FROM wm_location 
                WHERE warehouse_id = warehouseId AND locationtype = \'SHIPPING\'
                LIMIT 1;
                
                IF locationId IS NULL THEN
                    SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT = \'Shipping location not maintained\';
                END IF;
                
                -- Check how much has already been allocated
                SELECT IFNULL(SUM(moveqty), 0)
                INTO alreadyAllocatedQty
                FROM wm_movement
                WHERE issuancedetail_id = issuanceDetailId;
                
                -- If already fully allocated, return
                IF alreadyAllocatedQty >= neededQty THEN
                    SELECT \'Already fully allocated\' as message;
                ELSE
                    -- Calculate remaining quantity needed
                    SET remainingQty = neededQty - alreadyAllocatedQty;
                    SELECT CONCAT(\'Remaining quantity to allocate: \', remainingQty) as message;
                END IF;
            END
        ');

        // Create sproc_000_company stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_000_company;
            CREATE PROCEDURE sproc_000_company()
            BEGIN
                SELECT * FROM tbl_000_Company;
            END
        ');

        // Create sproc_000_customer_list stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_000_customer_list;
            CREATE PROCEDURE sproc_000_customer_list()
            BEGIN
                SELECT * FROM wm_customer;
            END
        ');

        // Create sproc_000_customer_master stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_000_customer_master;
            CREATE PROCEDURE sproc_000_customer_master()
            BEGIN
                SELECT * FROM wm_customer;
            END
        ');

        // Create sproc_000_item stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_000_item;
            CREATE PROCEDURE sproc_000_item()
            BEGIN
                SELECT * FROM wm_itemmaster;
            END
        ');

        // Create sproc_000_item_list stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_000_item_list;
            CREATE PROCEDURE sproc_000_item_list()
            BEGIN
                SELECT * FROM wm_itemmaster;
            END
        ');

        // Create sproc_000_location stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_000_location;
            CREATE PROCEDURE sproc_000_location()
            BEGIN
                SELECT * FROM wm_location;
            END
        ');

        // Create sproc_000_location_list stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_000_location_list;
            CREATE PROCEDURE sproc_000_location_list()
            BEGIN
                SELECT * FROM wm_location;
            END
        ');

        // Create sproc_000_user_warehouse_rights stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_000_user_warehouse_rights;
            CREATE PROCEDURE sproc_000_user_warehouse_rights(
                IN UserID INT,
                IN wID INT,
                IN isAccess BOOLEAN
            )
            BEGIN
                IF EXISTS (SELECT 1 FROM wm_userwarehouseright WHERE UserID = UserID AND wID = wID) THEN
                    UPDATE wm_userwarehouseright
                    SET isAccess = isAccess
                    WHERE UserID = UserID AND wID = wID;
                ELSE
                    INSERT INTO wm_userwarehouseright (UserID, wID, isAccess)
                    VALUES (UserID, wID, isAccess);
                END IF;
            END
        ');

        // Create sproc_000_warehouse stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_000_warehouse;
            CREATE PROCEDURE sproc_000_warehouse()
            BEGIN
                SELECT * FROM wm_warehouse;
            END
        ');

        // Create sproc_100_inventory stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_100_inventory;
            CREATE PROCEDURE sproc_100_inventory()
            BEGIN
                SELECT * FROM wm_inventory;
            END
        ');

        // Create sproc_100_movementhistory stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_100_movementhistory;
            CREATE PROCEDURE sproc_100_movementhistory()
            BEGIN
                SELECT * FROM wm_movementhistory;
            END
        ');

        // Create sproc_100_receiptheader stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_100_receiptheader;
            CREATE PROCEDURE sproc_100_receiptheader()
            BEGIN
                SELECT * FROM wm_receiptheader;
            END
        ');

        // Create sproc_100_receiptdetails stored procedure
        DB::unprepared('
            DROP PROCEDURE IF EXISTS sproc_100_receiptdetails;
            CREATE PROCEDURE sproc_100_receiptdetails()
            BEGIN
                SELECT * FROM wm_receiptdetail;
            END
        ');

       // Create sp_GetItemMfgExpiry stored procedure in MySQL
DB::unprepared("
    DROP PROCEDURE IF EXISTS sp_GetItemMfgExpiry;
    
    CREATE PROCEDURE sp_GetItemMfgExpiry(
        IN p_lotno VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
        IN p_itemcode VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
    )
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
        
        -- Initialize output parameters
        SET v_mdate = NOW();
        SET v_edate = NOW();
        
        -- Get item master data with explicit collation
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
                
                -- Handle non-numeric years (lookup from transaction codes)
                IF NOT (v_year REGEXP '^[0-9]+$') AND v_year IS NOT NULL AND v_year != '' AND v_year != '1' THEN
                    SELECT COALESCE(description, CAST(YEAR(NOW()) AS CHAR))
                    INTO v_year
                    FROM wm_transaction_code 
                    WHERE transaction_name = 'LOTCODE' COLLATE utf8mb4_unicode_ci
                    AND transaction_key = 'YEAR' COLLATE utf8mb4_unicode_ci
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
                
                -- Handle non-numeric days
                IF NOT (v_day REGEXP '^[0-9]+$') AND v_day IS NOT NULL AND v_day != '' AND v_day != '1' THEN
                    SELECT COALESCE(description, '01')
                    INTO v_day
                    FROM wm_transaction_code 
                    WHERE transaction_name = 'LOTCODE' COLLATE utf8mb4_unicode_ci
                    AND transaction_key = 'DAY' COLLATE utf8mb4_unicode_ci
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
                
                -- Handle non-numeric months
                IF NOT (v_month REGEXP '^[0-9]+$') AND v_month IS NOT NULL AND v_month != '' AND v_month != '1' THEN
                    SELECT COALESCE(description, '01')
                    INTO v_month
                    FROM wm_transaction_code 
                    WHERE transaction_name = 'LOTCODE' COLLATE utf8mb4_unicode_ci
                    AND transaction_key = 'MONTH' COLLATE utf8mb4_unicode_ci
                    AND identitycode = v_month COLLATE utf8mb4_unicode_ci
                    LIMIT 1;
                END IF;
                
                IF v_month IS NULL OR v_month = '' OR v_month = '1' THEN
                    SET v_month = '01';
                END IF;
                
                -- Construct the date
                IF v_year IS NOT NULL AND v_month IS NOT NULL AND v_day IS NOT NULL THEN
                    SET v_lotdate = STR_TO_DATE(CONCAT(v_year, '-', v_month, '-', v_day), '%Y-%m-%d');
                END IF;
            END IF;
        END IF;
        
        -- If lotdate is still NULL, set to current date
        IF v_lotdate IS NULL THEN
            SET v_lotdate = NOW();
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
        ELSE
            -- Default to manufacturing date if not specified
            SET v_mdate = v_lotdate;
            IF v_shelflifeunit = 'D' THEN
                SET v_edate = DATE_ADD(v_mdate, INTERVAL v_shelflife DAY);
            ELSE
                SET v_edate = DATE_ADD(v_mdate, INTERVAL v_shelflife MONTH);
            END IF;
        END IF;
        
        -- If dates are the same, add one month to expiry
        IF v_edate = v_mdate THEN
            SET v_edate = DATE_ADD(v_mdate, INTERVAL 1 MONTH);
        END IF;
        
        -- Return the result as a SELECT statement (simulating table return)
        SELECT v_mdate as MfgDate, v_edate as ExpDate;
    END
");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop all stored procedures
        $procedures = [
            '_AuditTrail',
            'GetCompany',
            'GetReceiveItem',
            'GetSubMenus',
            'GetUserForms',
            'GetUserMainMenu',
            'GetUserRights',
            'GetUserSubMenu',
            'GetUserWarehouse',
            'GetUserWarehouseRights',
            'SetUserRights',
            'sp_AutoAllocateIssuanceDetail',
            'sproc_000_customer_list',
            'sproc_000_customer_master',
            'sproc_000_item',
            'sproc_000_item_list',
            'sproc_000_location',
            'sproc_000_location_list',
            'sproc_000_user_warehouse_rights',
            'sproc_000_warehouse',
            'sproc_100_inventory',
            'sproc_100_movementhistory',
            'sproc_100_receiptheader',
            'sproc_100_receiptdetails',
            'sp_GetItemMfgExpiry'
        ];

        foreach ($procedures as $procedure) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$procedure}");
        }
    }
};
