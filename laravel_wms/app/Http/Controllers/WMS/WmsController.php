<?php

namespace App\Http\Controllers\WMS;

use App\Models\Core\Menu;
use Illuminate\Http\Request;
use App\Models\Wms\WmWarehouse;
use App\Http\Controllers\Controller;

class WmsController extends Controller
{
     public function getWarehouseName($warehouseId)
    {
        $warehouse = WmWarehouse::find($warehouseId);
        return $warehouse ? $warehouse->warehouse_name : 'Unknown Warehouse';
    }
    public function getUserMenusData($userId)
    {
        $menu = Menu::select('core_menu.*')
                    ->join('core_usermenus', 'core_menu.id', '=', 'core_usermenus.menu_id')
                    ->where('core_menu.is_active', 1)
                    ->where('core_menu.parent_id', 0)
                    ->where('core_usermenus.user_id', $userId)
                    ->orderBy('core_menu.sort_order', 'ASC')
                    ->get();

                // For each top-level menu item, fetch and attach its submenus based on user access
                $menu->each(function ($menuItem) use ($userId) {
                    $menuItem->submenus = Menu::select('core_menu.*')
                        ->join('core_usermenus', 'core_menu.id', '=', 'core_usermenus.menu_id')
                        ->where('core_menu.is_active', 1)
                        ->where('core_menu.parent_id', $menuItem->id)
                        ->where('core_usermenus.user_id', $userId)
                        ->orderBy('core_menu.sort_order', 'ASC')
                        ->get();
                });


        return $menu;
    }
}
