<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Wms\WmCustomer;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customers = [
            [
                'cuscode' => 'CUS001',
                'cusname' => 'Retail Store Chain A',
                'leadtime' => 3,
                'stockfreshness' => 30,
                'status' => 'A',
                'createdby' => 'admin',
                'created_at' => now(),
            ],
            [
                'cuscode' => 'CUS002',
                'cusname' => 'E-commerce Platform B',
                'leadtime' => 2,
                'stockfreshness' => 45,
                'status' => 'A',
                'createdby' => 'admin',
                'created_at' => now(),
            ],
            [
                'cuscode' => 'CUS003',
                'cusname' => 'Wholesale Distributor C',
                'leadtime' => 5,
                'stockfreshness' => 60,
                'status' => 'A',
                'createdby' => 'admin',
                'created_at' => now(),
            ],
            [
                'cuscode' => 'CUS004',
                'cusname' => 'Manufacturing Company D',
                'leadtime' => 7,
                'stockfreshness' => 90,
                'status' => 'A',
                'createdby' => 'admin',
                'created_at' => now(),
            ],
            [
                'cuscode' => 'CUS005',
                'cusname' => 'Healthcare Provider E',
                'leadtime' => 1,
                'stockfreshness' => 15,
                'status' => 'A',
                'createdby' => 'admin',
                'created_at' => now(),
            ],
        ];

        foreach ($customers as $customer) {
            WmCustomer::create($customer);
        }
    }
}
