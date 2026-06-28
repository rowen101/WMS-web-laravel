<?php

namespace Database\Seeders\core;

use App\Models\Core\UserMenu;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class CoreUseMenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $usermenus = $this->importMenuFromCSV();
        UserMenu::insert($usermenus ?? []);
    }

    private function importMenuFromCSV() {
        $filename = database_path('seeders/core/seedfiles/CoreUserMenus.csv');
        if( ! $filehandle = fopen($filename, 'r') ) return;

        $tablecolumns = array('user_id','menu_id','is_manage','is_active');

        while( $rowvalues = fgetcsv($filehandle) ) {
            if ($rowvalues[0] == 'name') continue;
            
            // Skip empty rows or rows that don't have the correct number of columns
            if (empty($rowvalues) || count($rowvalues) !== count($tablecolumns)) {
                continue;
            }
            
            $usermenus[] = array_combine($tablecolumns,$rowvalues);
        }
        return $usermenus;
    }
}
