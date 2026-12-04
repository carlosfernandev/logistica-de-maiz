<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->company(),
            'ruc' => fake()->unique()->numerify('#############'),
            'contacto' => fake()->name(),
            'precio_base' => fake()->randomFloat(2, 15, 22),
            'precio_piso' => fake()->randomFloat(2, 15, 18),
            'precio_techo' => fake()->randomFloat(2, 18, 22),
        ];
    }
}
