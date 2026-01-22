<?php

namespace Database\Seeders;

use App\Models\Wallet;
use Illuminate\Database\Seeder;

class SystemWalletSeeder extends Seeder
{
    public function run(): void
    {
        Wallet::updateOrCreate(
            [
                'name' => 'holding',
                'currency' => 'NGN',
                'type' => 'system',
            ],
            [
                'balance' => '0',
            ]
        );

        Wallet::updateOrCreate(
            [
                'name' => 'settlement',
                'currency' => 'NGN',
                'type' => 'system',
            ],
            [
                'balance' => '0',
            ]
        );

        Wallet::updateOrCreate(
            [
                'name' => 'crypto_clearing',
                'currency' => 'USDT',
                'type' => 'system',
            ],
            ['balance' => '0']
        );

        Wallet::updateOrCreate(
            [
                'name' => 'withdrawal_holding',
                'currency' => 'NGN',
                'type' => 'system',
            ],
            ['balance' => '0']
        );

        Wallet::updateOrCreate(
            [
                'name' => 'external_settlement',
                'currency' => 'NGN',
                'type' => 'system',
            ],
            ['balance' => '0']
        );

    }
}
