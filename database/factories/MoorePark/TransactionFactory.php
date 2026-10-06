<?php

namespace Database\Factories\MoorePark;

use App\Models\MoorePark\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MoorePark\Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'type' => Transaction::TYPE_RENT_INCOME,
            'amount' => $this->faker->randomFloat(2, 500, 1500),
            'status' => Transaction::STATUS_PENDING,
            'month' => now()->startOfMonth(),
            'due_date' => now()->startOfMonth(),
        ];
    }

    public function configure()
    {
        return $this->afterMaking(function (Transaction $transaction) {
            if ($transaction->expected_amount === null) {
                $transaction->expected_amount = $transaction->amount;
            }
        });
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => Transaction::STATUS_PAID,
            'paid_at' => now(),
        ]);
    }
}
