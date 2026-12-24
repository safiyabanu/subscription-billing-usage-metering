<?php

namespace Database\Seeders;

use App\Models\Merchant;
use App\Models\Customer;
use Illuminate\Database\Seeder;

class MerchantCustomerSeeder extends Seeder
{
    public function run(): void
    {
        // Create or retrieve the demo merchant.
        $merchant = Merchant::firstOrCreate(
            ['email' => 'admin@abc.com'],
            [
                'name' => 'ABC Technologies',
                'password' => 'password123',
                'status' => 'active',
            ]
        );

        // Create demo customers under this merchant.
        $customers = [
            [
                'name' => 'John',
                'email' => 'john@example.com',
            ],
            [
                'name' => 'Mary',
                'email' => 'mary@example.com',
            ],
            [
                'name' => 'David',
                'email' => 'david@example.com',
            ],
        ];

        foreach ($customers as $customerData) {

            Customer::firstOrCreate(
                [
                    'merchant_id' => $merchant->id,
                    'email' => $customerData['email'],
                ],
                [
                    'name' => $customerData['name'],
                    'password' => 'password123',
                    'status' => 'active',
                ]
            );
        }
    }
}