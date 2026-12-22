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
 * inside the action's transaction or before it opened.
 */
final class StubPrecondition implements Precondition
{
    public int $evaluations = 0;

    /** @var list<int> */
    public array $transactionLevels = [];

    public function __construct(private readonly ?Throwable $refusal = null) {}

    public function handle(Data $data, Closure $next): mixed
    {
        $this->evaluations++;
        $this->transactionLevels[] = DB::transactionLevel();

        if ($this->refusal !== null) {
            throw $this->refusal;
        }

        return $next($data);
    }
}
