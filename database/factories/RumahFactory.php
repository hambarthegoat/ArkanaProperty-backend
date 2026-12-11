<?php

namespace Database\Factories;

use App\Models\Kavling;
use App\Models\Rumah;
use App\Models\TipeRumah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rumah>
 */
class RumahFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_tipe' => TipeRumah::factory(),
            // The kavling lies in the same project as the house type.
            'id_kavling' => fn (array $attributes) => Kavling::factory()->create([
                'id_perumahan' => TipeRumah::findOrFail($attributes['id_tipe'])->id_perumahan,
            ])->id,
            'status' => 'tersedia',
        ];
    }
}
