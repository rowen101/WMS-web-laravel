<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class POHeaderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $poHeaders = [
            [
                'warehouse_id' => 1,
                'supplier_id' => 1,
                'pono' => '',
                'podate' => now()->subDays(10),
                'referenceno' => 'REF-001',
                'documentno' => 'DOC-001',
                'documentdate' => now()->subDays(10),
                'supname' => 'ABC Electronics Ltd',
                'deliveryno' => 'DEL-001',
                'trucker' => 'FastTrack Logistics',
                'plateno' => 'ABC-123',
                'cvno' => 'CV-001',
                'driver' => 'John Doe',
                'expecteddate' => now()->addDays(5),
                'remarks' => 'Urgent delivery required',
                'recordsource' => 'MANUAL',
                'tracecode' => 'TRC-001',
                'status' => 'O',
                'createdby' => 'system',
                'created_at' => now()->subDays(10)
            ],
            [
                'warehouse_id' => 1,
                'supplier_id' => 2,
                'pono' => '',
                'podate' => now()->subDays(8),
                'referenceno' => 'REF-002',
                'documentno' => 'DOC-002',
                'documentdate' => now()->subDays(8),
                'supname' => 'XYZ Manufacturing Co',
                'deliveryno' => 'DEL-002',
                'trucker' => 'QuickMove Transport',
                'plateno' => 'XYZ-456',
                'cvno' => 'CV-002',
                'driver' => 'Jane Smith',
                'expecteddate' => now()->addDays(3),
                'remarks' => 'Standard delivery',
                'recordsource' => 'MANUAL',
                'tracecode' => 'TRC-002',
                'status' => 'O',
                'createdby' => 'system',
                'created_at' => now()->subDays(8)
            ],
            [
                'warehouse_id' => 2,
                'supplier_id' => 3,
                'pono' => '',
                'podate' => now()->subDays(6),
                'referenceno' => 'REF-003',
                'documentno' => 'DOC-003',
                'documentdate' => now()->subDays(6),
                'supname' => 'Global Parts Supplier',
                'deliveryno' => 'DEL-003',
                'trucker' => 'Express Cargo',
                'plateno' => 'GBL-789',
                'cvno' => 'CV-003',
                'driver' => 'Mike Johnson',
                'expecteddate' => now()->addDays(2),
                'remarks' => 'Express delivery for critical parts',
                'recordsource' => 'MANUAL',
                'tracecode' => 'TRC-003',
                'status' => 'P',
                'createdby' => 'system',
                'created_at' => now()->subDays(6)
            ],
            [
                'warehouse_id' => 2,
                'supplier_id' => 4,
                'pono' => '',
                'podate' => now()->subDays(4),
                'referenceno' => 'REF-004',
                'documentno' => 'DOC-004',
                'documentdate' => now()->subDays(4),
                'supname' => 'Tech Solutions Inc',
                'deliveryno' => 'DEL-004',
                'trucker' => 'Reliable Freight',
                'plateno' => 'TSI-012',
                'cvno' => 'CV-004',
                'driver' => 'Sarah Wilson',
                'expecteddate' => now()->addDays(7),
                'remarks' => 'Bulk order for Q1',
                'recordsource' => 'MANUAL',
                'tracecode' => 'TRC-004',
                'status' => 'O',
                'createdby' => 'system',
                'created_at' => now()->subDays(4)
            ],
            [
                'warehouse_id' => 3,
                'supplier_id' => 5,
                'pono' => '',
                'podate' => now()->subDays(2),
                'referenceno' => 'REF-005',
                'documentno' => 'DOC-005',
                'documentdate' => now()->subDays(2),
                'supname' => 'Industrial Equipment Corp',
                'deliveryno' => 'DEL-005',
                'trucker' => 'Heavy Haul Transport',
                'plateno' => 'IEC-345',
                'cvno' => 'CV-005',
                'driver' => 'Robert Brown',
                'expecteddate' => now()->addDays(10),
                'remarks' => 'Heavy equipment delivery',
                'recordsource' => 'MANUAL',
                'tracecode' => 'TRC-005',
                'status' => 'O',
                'createdby' => 'system',
                'created_at' => now()->subDays(2)
            ]
        ];

        DB::table('wm_poheader')->insert($poHeaders);
    }
}
