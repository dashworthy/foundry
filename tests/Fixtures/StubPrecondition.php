<?php

declare(strict_types=1);

namespace Dashworthy\Foundry\Tests\Fixtures;

use Closure;
use Dashworthy\Foundry\Data\Data;
use Dashworthy\Foundry\Preconditions\Precondition;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * A precondition pipe for tests: passes through to $next by default, or
 * throws a configured exception to simulate a refusal — standing in for
 * whatever exception an application's own precondition would throw. It records
 * the transaction level at each evaluation, so a test can tell whether it ran
 * inside the action's transaction or before it opened. An optional effect runs
 * at each evaluation, before any refusal, so a test can write a row and then
 * see whether the transaction kept it.
 */
final class StubPrecondition implements Precondition
{
    public int $evaluations = 0;

    /** @var list<int> */
    public array $transactionLevels = [];

    /**
     * @param  (Closure(): mixed)|null  $effect
     */
    public function __construct(
        private readonly ?Throwable $refusal = null,
        private readonly ?Closure $effect = null,
    ) {}

    public function handle(Data $data, Closure $next): mixed
    {
        $this->evaluations++;
        $this->transactionLevels[] = DB::transactionLevel();

        if ($this->effect !== null) {
            ($this->effect)();
        }

        if ($this->refusal !== null) {
            throw $this->refusal;
        }

        return $next($data);
    }
}
