<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class RentalSeeder extends Seeder
{
    /**
     * Data transaksi dibuat manual (bukan Factory) supaya konsisten dengan aturan bisnis:
     * - total = harga per hari x lama sewa
     * - kendaraan yang masih disewa berstatus 'disewa'
     * - denda = hari telat x total harga per hari
     */
    public function run(): void
    {
        $customerIds = Customer::pluck('id');
        $userIds = User::pluck('id');

        for ($i = 0; $i < 10; $i++) {
            $tersedia = Vehicle::where('status', 'tersedia')->inRandomOrder()->take(fake()->numberBetween(1, 2))->get();

            if ($tersedia->isEmpty()) {
                break;
            }

            $tanggalSewa = now()->subDays(fake()->numberBetween(1, 20))->startOfDay();
            $lamaHari = fake()->numberBetween(1, 5);
            $tanggalKembali = $tanggalSewa->copy()->addDays($lamaHari);
            $hargaPerHari = $tersedia->sum('harga_per_hari');

            // Transaksi yang jatuh temponya sudah lewat sebagian besar sudah dikembalikan
            $sudahKembali = $tanggalKembali->isPast() && fake()->boolean(75);
            $telat = $sudahKembali ? fake()->randomElement([0, 0, 0, 1, 2]) : 0;

            $rental = Rental::create([
                'customer_id' => $customerIds->random(),
                'user_id' => $userIds->random(),
                'tanggal_sewa' => $tanggalSewa->toDateString(),
                'tanggal_kembali' => $tanggalKembali->toDateString(),
                'tanggal_dikembalikan' => $sudahKembali ? $tanggalKembali->copy()->addDays($telat)->toDateString() : null,
                'total_harga' => $hargaPerHari * $lamaHari,
                'denda' => $telat * $hargaPerHari,
                'status' => $sudahKembali ? 'dikembalikan' : 'disewa',
            ]);

            foreach ($tersedia as $vehicle) {
                $rental->rentalItems()->create([
                    'vehicle_id' => $vehicle->id,
                    'harga_per_hari' => $vehicle->harga_per_hari,
                    'subtotal' => $vehicle->harga_per_hari * $lamaHari,
                ]);

                if (! $sudahKembali) {
                    $vehicle->update(['status' => 'disewa']);
                }
            }
        }
    }
}
