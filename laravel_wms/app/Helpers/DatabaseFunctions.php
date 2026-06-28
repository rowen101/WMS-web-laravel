<?php

namespace App\Helpers;

use Carbon\Carbon;

class DatabaseFunctions
{
    /**
     * AlphaNum function - Extracts alphanumeric characters from a string
     * Equivalent to SQL Server AlphaNum function
     */
    public static function alphaNum($input)
    {
        if (empty($input)) {
            return '';
        }
        
        return preg_replace('/[^a-zA-Z0-9]/', '', $input);
    }

    /**
     * CheckEmployeeExist function - Checks if employee exists
     * Returns 1 if exists, 0 if not
     */
    public static function checkEmployeeExist($employeeCode)
    {
        // This would typically check against your employee table
        // For now, returning a basic implementation
        return !empty($employeeCode) ? 1 : 0;
    }

    /**
     * f_ConvertYWDFormatToDate - Converts YWD format to date
     * @param string $ywd - Year Week Day format (e.g., "24051" for 2024, week 5, day 1)
     * @return Carbon|null
     */
    public static function convertYWDFormatToDate($ywd)
    {
        if (empty($ywd) || strlen($ywd) < 4) {
            return null;
        }

        try {
            // Extract year (first 2 digits), week (next 2), day (last digit)
            $year = 2000 + (int)substr($ywd, 0, 2);
            $week = (int)substr($ywd, 2, 2);
            $day = isset($ywd[4]) ? (int)substr($ywd, 4, 1) : 1;

            // Create date from year and week
            $date = Carbon::createFromDate($year, 1, 1);
            $date->addWeeks($week - 1);
            
            // Adjust for day of week (1 = Monday)
            if ($day > 1) {
                $date->addDays($day - 1);
            }

            return $date;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * f_GetItemMfgExpiry - Calculates manufacturing and expiry dates based on lot format
     * @param string $lotFormat - Format string (e.g., "YYWWD")
     * @param string $lotNumber - Lot number
     * @param int $shelfLife - Shelf life in days
     * @return array ['mfg_date' => Carbon, 'exp_date' => Carbon]
     */
    public static function getItemMfgExpiry($lotFormat, $lotNumber, $shelfLife = 0)
    {
        $result = ['mfg_date' => null, 'exp_date' => null];

        if (empty($lotFormat) || empty($lotNumber)) {
            return $result;
        }

        try {
            // Handle different lot formats
            switch (strtoupper($lotFormat)) {
                case 'YYWWD':
                    // Year (2 digits), Week (2 digits), Day (1 digit)
                    if (strlen($lotNumber) >= 5) {
                        $year = 2000 + (int)substr($lotNumber, 0, 2);
                        $week = (int)substr($lotNumber, 2, 2);
                        $day = (int)substr($lotNumber, 4, 1);
                        
                        $mfgDate = Carbon::createFromDate($year, 1, 1);
                        $mfgDate->addWeeks($week - 1);
                        if ($day > 1) {
                            $mfgDate->addDays($day - 1);
                        }
                        
                        $result['mfg_date'] = $mfgDate;
                        
                        if ($shelfLife > 0) {
                            $result['exp_date'] = $mfgDate->copy()->addDays($shelfLife);
                        }
                    }
                    break;

                case 'YYMMDD':
                    // Year (2 digits), Month (2 digits), Day (2 digits)
                    if (strlen($lotNumber) >= 6) {
                        $year = 2000 + (int)substr($lotNumber, 0, 2);
                        $month = (int)substr($lotNumber, 2, 2);
                        $day = (int)substr($lotNumber, 4, 2);
                        
                        $mfgDate = Carbon::createFromDate($year, $month, $day);
                        $result['mfg_date'] = $mfgDate;
                        
                        if ($shelfLife > 0) {
                            $result['exp_date'] = $mfgDate->copy()->addDays($shelfLife);
                        }
                    }
                    break;

                case 'MMYY':
                    // Month (2 digits), Year (2 digits)
                    if (strlen($lotNumber) >= 4) {
                        $month = (int)substr($lotNumber, 0, 2);
                        $year = 2000 + (int)substr($lotNumber, 2, 2);
                        
                        $mfgDate = Carbon::createFromDate($year, $month, 1);
                        $result['mfg_date'] = $mfgDate;
                        
                        if ($shelfLife > 0) {
                            $result['exp_date'] = $mfgDate->copy()->addDays($shelfLife);
                        }
                    }
                    break;

                default:
                    // Try to parse as a direct date
                    $mfgDate = Carbon::parse($lotNumber);
                    $result['mfg_date'] = $mfgDate;
                    
                    if ($shelfLife > 0) {
                        $result['exp_date'] = $mfgDate->copy()->addDays($shelfLife);
                    }
                    break;
            }
        } catch (\Exception $e) {
            // Return null dates if parsing fails
        }

        return $result;
    }

    /**
     * GetMMYY - Converts datetime to MMYY format string
     * @param Carbon|string $date
     * @return string
     */
    public static function getMMYY($date)
    {
        try {
            if (is_string($date)) {
                $date = Carbon::parse($date);
            }
            
            if ($date instanceof Carbon) {
                return $date->format('my'); // mm + yy format
            }
        } catch (\Exception $e) {
            // Return empty string if parsing fails
        }

        return '';
    }

    /**
     * Helper function to get current timestamp in SQL Server format
     */
    public static function getCurrentTimestamp()
    {
        return Carbon::now()->format('Y-m-d H:i:s.v');
    }

    /**
     * Helper function to format date for SQL Server compatibility
     */
    public static function formatDateForSQL($date)
    {
        try {
            if (is_string($date)) {
                $date = Carbon::parse($date);
            }
            
            if ($date instanceof Carbon) {
                return $date->format('Y-m-d H:i:s');
            }
        } catch (\Exception $e) {
            return null;
        }

        return null;
    }
}