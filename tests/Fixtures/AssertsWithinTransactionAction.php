<?php

declare(strict_types=1);

namespace Dashworthy\Foundry\Tests\Fixtures;

/**
 * A FixtureAction whose preconditions run inside its transaction, as an action
 * whose precondition locks the rows handle() then writes would declare.
 *
 * @extends FixtureAction
 */
class AssertsWithinTransactionAction extends FixtureAction
{
    protected function assertsWithinTransaction(): bool
    {
        return true;
    }
}
