<?php

namespace Modules\SITE\Interfaces;

/**
 * Settings are a keyed map rather than a list of rows, so this contract
 * deliberately does not extend the DataTable interfaces - there is
 * nothing to paginate or filter.
 */
interface SettingRepositoryInterface
{
    /** @return array<string, string|null> */
    public function all(): array;

    /**
     * @param  array<string, string|null>  $values
     */
    public function setMany(array $values): void;
}
