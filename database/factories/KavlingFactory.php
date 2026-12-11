<?php

namespace Database\Factories;

use App\Models\Kavling;
use App\Models\Perumahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kavling>
 */
class KavlingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_perumahan' => Perumahan::factory(),
            'id_blok' => null,
            'nomor_kavling' => 'A-'.fake()->unique()->numerify('###'),
        ];
    }
}
