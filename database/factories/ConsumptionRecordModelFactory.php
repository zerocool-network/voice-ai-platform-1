<?php

namespace Database\Factories;

use App\Infrastructure\Persistence\Eloquent\ConsumptionRecordModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConsumptionRecordModel>
 */
class ConsumptionRecordModelFactory extends Factory
{
    protected $model = ConsumptionRecordModel::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'minutes',
            'amount' => 0,
            'cost_cents' => 0,
        ];
    }
}
