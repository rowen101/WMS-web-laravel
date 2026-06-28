<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WmWarehouseSettingSeeder extends Seeder
{
    public function run(): void
    {
        $baseSettings = [
            ['groupcode' => 'WAREHOUSE', 'code' => 'DECIMALFORMAT', 'description' => 'Numeric Decimal Format', 'valuedatatype' => 'STRING', 'settingvalue' => '#,###,###'],
            ['groupcode' => 'RECEIPT', 'code' => 'PRINTFORM', 'description' => 'Receiving Print form', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_receipt_default'],
            ['groupcode' => 'WAREHOUSE', 'code' => 'DATEFORMAT', 'description' => 'Date Format', 'valuedatatype' => 'STRING', 'settingvalue' => 'yyy/mm/dd'],
            ['groupcode' => 'LABEL', 'code' => 'PRINTFORM', 'description' => 'Batch Label form', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_batch_label_default'],
            ['groupcode' => 'LABEL', 'code' => 'CONTROLNOPREFIX', 'description' => 'Control No Prefix', 'valuedatatype' => 'STRING', 'settingvalue' => 'BL'],
            ['groupcode' => 'LABEL', 'code' => 'CONTROLNODIGIT', 'description' => 'Control No Prefix', 'valuedatatype' => 'STRING', 'settingvalue' => '00000000'],
            ['groupcode' => 'PICKLISTFORM', 'code' => 'PICKERSCOPY', 'description' => 'Picker Copy', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_picklist_picker_sysu'],
            ['groupcode' => 'PICKLISTFORM', 'code' => 'CHECKERSCOPY', 'description' => 'Checker Copy', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_picklist_checker_sysu'],
            ['groupcode' => 'PICKLISTFORM', 'code' => 'TRUCKERSCOPY', 'description' => 'Trucker Copy', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_picklist_trucker'],
            ['groupcode' => 'RECEIPT', 'code' => 'CONTROLNOPREFIX', 'description' => 'Control No Prefix', 'valuedatatype' => 'STRING', 'settingvalue' => 'RR'],
            ['groupcode' => 'RECEIPT', 'code' => 'CONTROLNODIGIT', 'description' => 'Control No Prefix', 'valuedatatype' => 'STRING', 'settingvalue' => '00000000'],
            ['groupcode' => 'ISSUANCE', 'code' => 'PRINTFORM', 'description' => 'Batch Label form', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_issuance_default'],
            ['groupcode' => 'ISSUANCE', 'code' => 'CONTROLNOPREFIX', 'description' => 'Control No Prefix', 'valuedatatype' => 'STRING', 'settingvalue' => 'SI'],
            ['groupcode' => 'ISSUANCE', 'code' => 'CONTROLNODIGIT', 'description' => 'Control No Prefix', 'valuedatatype' => 'STRING', 'settingvalue' => '00000000'],
            ['groupcode' => 'DISPATCH', 'code' => 'PRINTFORM', 'description' => 'Batch Label form', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_dispatch_default'],
            ['groupcode' => 'DISPATCH', 'code' => 'CONTROLNOPREFIX', 'description' => 'Control No Prefix', 'valuedatatype' => 'STRING', 'settingvalue' => 'DP'],
            ['groupcode' => 'DISPATCH', 'code' => 'CONTROLNODIGIT', 'description' => 'Control No Prefix', 'valuedatatype' => 'STRING', 'settingvalue' => '00000000'],
            ['groupcode' => 'MOVEMENT', 'code' => 'FORM', 'description' => 'Transfer Lists', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_movement_list'],
            ['groupcode' => 'PURCHASEORDER', 'code' => 'CONTROLNODIGIT', 'description' => 'Control number digits', 'valuedatatype' => 'STRING', 'settingvalue' => '00000000'],
            ['groupcode' => 'PURCHASEORDER', 'code' => 'CONTROLNOPREFIX', 'description' => 'Control number prefix', 'valuedatatype' => 'STRING', 'settingvalue' => 'PO'],
            ['groupcode' => 'PURCHASEORDER', 'code' => 'DEFAULTPRINTER', 'description' => 'Default Printer', 'valuedatatype' => 'STRING', 'settingvalue' => ''],
            ['groupcode' => 'PURCHASEORDER', 'code' => 'PRINTFORM', 'description' => 'Print form layout', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_po_default'],
            ['groupcode' => 'LABELONLOC', 'code' => 'DEFAULTPRINTER', 'description' => 'Default Printer', 'valuedatatype' => 'STRING', 'settingvalue' => ''],
            ['groupcode' => 'LABELONLOC', 'code' => 'PRINTFORM', 'description' => 'Print form layout', 'valuedatatype' => 'STRING', 'settingvalue' => 'd_printform_batch_label_on_loc_default'],
        ];

        $warehouseIds = [1, 2];
        $now = now();

        foreach ($warehouseIds as $warehouseId) {
            foreach ($baseSettings as $setting) {
                $settingValue = $setting['settingvalue'];
                if (
                    (int)$warehouseId === 2
                    && $setting['groupcode'] === 'LABEL'
                    && $setting['code'] === 'CONTROLNOPREFIX'
                ) {
                    $settingValue = '';
                }

                DB::table('wm_warehousesetting')->updateOrInsert(
                    [
                        'warehouse_id' => $warehouseId,
                        'groupcode' => $setting['groupcode'],
                        'code' => $setting['code'],
                    ],
                    [
                        'description' => $setting['description'],
                        'valuedatatype' => $setting['valuedatatype'],
                        'settingvalue' => $settingValue,
                        'createdby' => 'system',
                        'updatedby' => 'system',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );
            }
        }
    }
}
