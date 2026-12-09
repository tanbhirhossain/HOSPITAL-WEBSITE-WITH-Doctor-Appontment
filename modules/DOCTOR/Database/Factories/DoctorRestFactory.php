<?php

namespace Modules\DOCTOR\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\DOCTOR\Models\DoctorRest;

/**
 * @extends Factory<DoctorRest>
 */
class DoctorRestFactory extends Factory
{
    protected $model = DoctorRest::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $start = Carbon::instance($this->faker->dateTimeBetween('+1 day', '+2 months'))->startOfDay();

        return [
            'doctor_id' => null,
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays($this->faker->numberBetween(0, 9))->toDateString(),
            'type' => $this->faker->randomElement(DoctorRest::TYPES),
            'reason' => $this->faker->optional(0.6)->sentence(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    /** An absence with no end date - covers everything from start_date on. */
    public function openEnded(): static
    {
        return $this->state(fn (): array => ['end_date' => null]);
    }

    /**
     * Pin the absence to an exact window.
     */
    public function covering(Carbon|string $from, Carbon|string|null $to = null): static
    {
        $start = $from instanceof Carbon ? $from : Carbon::parse($from);

        return $this->state(fn (): array => [
            'start_date' => $start->toDateString(),
            'end_date' => $to === null ? null : ($to instanceof Carbon ? $to : Carbon::parse($to))->toDateString(),
        ]);
    }

    public function ofType(string $type): static
    {
        return $this->state(fn (): array => ['type' => $type]);
    }
}
