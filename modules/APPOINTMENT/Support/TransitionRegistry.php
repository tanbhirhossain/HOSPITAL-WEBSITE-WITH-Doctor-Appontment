<?php

namespace Modules\APPOINTMENT\Support;

use Modules\APPOINTMENT\Contracts\AppointmentTransition;
use Modules\APPOINTMENT\Exceptions\AppointmentException;

/**
 * Holds the legal state changes, keyed by name.
 *
 * The service asks the registry for a transition rather than knowing the
 * list itself, so a sixth state is a new class plus a binding.
 */
class TransitionRegistry
{
    /** @var array<string, AppointmentTransition> */
    private array $transitions = [];

    /** @param iterable<AppointmentTransition> $transitions */
    public function __construct(iterable $transitions = [])
    {
        foreach ($transitions as $transition) {
            $this->register($transition);
        }
    }

    public function register(AppointmentTransition $transition): self
    {
        $this->transitions[$transition->name()] = $transition;

        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->transitions[$name]);
    }

    /** @throws AppointmentException */
    public function get(string $name): AppointmentTransition
    {
        if (! isset($this->transitions[$name])) {
            throw AppointmentException::invalidTransition('unknown', $name);
        }

        return $this->transitions[$name];
    }

    /** @return array<string, string> name => target status */
    public function targets(): array
    {
        $out = [];

        foreach ($this->transitions as $name => $transition) {
            $out[$name] = $transition->to();
        }

        return $out;
    }
}
