<?php

namespace Modules\FRONTEND\Support;

use Modules\FRONTEND\Contracts\HomeCollectionTransition;
use Modules\FRONTEND\Exceptions\HomeCollectionException;

/**
 * Holds the legal state changes, keyed by name.
 *
 * The service asks the registry for a transition rather than carrying the
 * list itself, so a fifth state is a new class plus an entry in the
 * provider. Copied from APPOINTMENT\Support\TransitionRegistry on purpose:
 * both lifecycles should be readable the same way.
 */
class TransitionRegistry
{
    /** @var array<string, HomeCollectionTransition> */
    private array $transitions = [];

    /** @param iterable<HomeCollectionTransition> $transitions */
    public function __construct(iterable $transitions = [])
    {
        foreach ($transitions as $transition) {
            $this->register($transition);
        }
    }

    public function register(HomeCollectionTransition $transition): self
    {
        $this->transitions[$transition->name()] = $transition;

        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->transitions[$name]);
    }

    /** @throws HomeCollectionException */
    public function get(string $name): HomeCollectionTransition
    {
        if (! isset($this->transitions[$name])) {
            throw HomeCollectionException::unknownTransition($name);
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
