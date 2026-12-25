<?php

namespace Database\Factories;

use App\Modules\Stok\Models\Barang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barang>
 */
class BarangFactory extends Factory
{
    protected $model = Barang::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hargaBeli = fake()->numberBetween(2, 80) * 10_000;

        return [
            'kode'         => 'BRG-' . fake()->unique()->numerify('######'),
            'nama'         => fake()->randomElement(['LCD', 'Baterai', 'Konektor cas', 'Kamera belakang']) . ' ' . fake()->bothify('?## ##'),
            'kategori'     => fake()->randomElement(Barang::KATEGORI),
            'satuan'       => 'pcs',
            'harga_beli'   => $hargaBeli,
            'harga_jual'   => (int) ($hargaBeli * 1.3),
            'stok'         => 10,
            'stok_minimum' => 2,
        ];
    }

    public function stok(int $stok, int $minimum = 2): static
    {
        return $this->state(['stok' => $stok, 'stok_minimum' => $minimum]);
    }
}
