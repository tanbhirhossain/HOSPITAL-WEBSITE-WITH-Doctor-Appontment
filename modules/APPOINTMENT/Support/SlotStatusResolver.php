<?php

namespace Modules\APPOINTMENT\Support;

use Modules\APPOINTMENT\Contracts\SlotStatusRule;

/**
 * Asks each registered rule in priority order and takes the first match.
 *
 * Rules are injected, so adding a status is a binding in the service
 * provider rather than an edit here.
 */
class SlotStatusResolver
{
    /** @var array<int, SlotStatusRule> */
    private array $rules = [];

    /** @param iterable<SlotStatusRule> $rules */
    public function __construct(iterable $rules = [])
    {
        foreach ($rules as $rule) {
            $this->add($rule);
        }
    }

    public function add(SlotStatusRule $rule): self
    {
        $this->rules[] = $rule;

        usort(
            $this->rules,
            fn (SlotStatusRule $a, SlotStatusRule $b): int => $a->priority() <=> $b->priority(),
        );

        return $this;
    }

    public function resolve(SlotContext $context): string
    {
        foreach ($this->rules as $rule) {
            if ($rule->matches($context)) {
                return $rule->status();
            }
        }

        // Unreachable while FreeRule is registered; kept so the resolver
        // has a defined answer rather than an implicit null.
        return 'free';
    }
}
