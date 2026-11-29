<?php

namespace Database\Factories;

use App\Models\UnitKerja;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitKerja>
 */
class UnitKerjaFactory extends Factory
{
    protected $model = UnitKerja::class;

    public function definition(): array
    {
        return [
            'kode_unit' => 'UNIT-'.fake()->unique()->numerify('####'),
            'nama_unit' => 'Unit Kerja '.fake()->city(),
            'wilayah_daop' => 'Daop '.fake()->numberBetween(1, 9).' '.fake()->city(),
            'tipe_unit' => fake()->randomElement([
                'daop_divre',
                'depo_sarana',
                'resort_prasarana',
                'stasiun',
            ]),
        ];
    }
}
