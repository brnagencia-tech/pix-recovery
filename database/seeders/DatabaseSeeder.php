<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\CartRecoveryJob;
use App\Models\Client;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $client = Client::query()->firstOrCreate(
                ['name' => 'Loja Demo Pix']
            );

            $client->fill([
                'whatsapp_phone' => '+5511999990000',
                'meta_phone_id' => '1234567890',
                'meta_access_token' => 'EAAB123456789',
                'config_json' => [
                    'funnel' => [
                        'after_1h' => [
                            'enabled' => true,
                            'template' => 'cart_reminder_template_v1',
                            'variables' => [
                                'text' => 'Olá {{nome}}, percebemos que você não concluiu seu pagamento Pix. Clique e retome agora mesmo!'
                            ],
                        ],
                        'after_2h' => [
                            'enabled' => true,
                            'template' => 'cart_reminder_template_v1',
                        ],
                        'after_24h' => [
                            'enabled' => true,
                            'template' => 'cart_reminder_template_v1',
                        ],
                        'after_48h' => [
                            'enabled' => false,
                            'template' => 'cart_reminder_template_v1',
                        ],
                    ],
                    'utm_base' => 'https://demo.loja.com/retomar',
                ],
                'is_active' => true,
            ])->save();

            $master = User::query()->firstOrCreate([
                'email' => 'master@pixrecovery.test',
            ], [
                'name' => 'Master User',
                'role' => UserRole::MASTER,
                'password_hash' => 'password',
            ]);

            $admin = User::query()->firstOrCreate([
                'email' => 'admin@pixrecovery.test',
            ], [
                'name' => 'Admin Demo',
                'client_id' => $client->id,
                'role' => UserRole::ADMIN,
                'password_hash' => 'password',
            ]);

            $staff = User::query()->firstOrCreate([
                'email' => 'staff@pixrecovery.test',
            ], [
                'name' => 'Funcionário Demo',
                'client_id' => $client->id,
                'role' => UserRole::STAFF,
                'password_hash' => 'password',
            ]);

            if (! $client->carts()->exists()) {
                $cart = Cart::create([
                    'client_id' => $client->id,
                    'customer_name' => 'João Cliente',
                    'customer_phone' => '+5511988877766',
                    'items' => [
                        ['name' => 'Camiseta Tech', 'qty' => 1, 'price' => 129.90],
                        ['name' => 'Boné Street', 'qty' => 1, 'price' => 89.90],
                    ],
                    'total' => 219.80,
                    'status' => 'pending',
                    'provider_charge_id' => 'CHG-PIX-DEMO-001',
                    'pix_key' => 'pix+key@demo.com',
                    'expires_at' => Carbon::now()->addHours(1),
                ]);

                foreach ([
                    CartRecoveryJob::STEP_AFTER_1H => Carbon::now()->addHour(),
                    CartRecoveryJob::STEP_AFTER_2H => Carbon::now()->addHours(2),
                    CartRecoveryJob::STEP_AFTER_24H => Carbon::now()->addDay(),
                    CartRecoveryJob::STEP_AFTER_48H => Carbon::now()->addDays(2),
                ] as $step => $scheduledAt) {
                    CartRecoveryJob::create([
                        'cart_id' => $cart->id,
                        'client_id' => $client->id,
                        'step' => $step,
                        'scheduled_at' => $scheduledAt,
                    ]);
                }
            }
        });
    }
}
