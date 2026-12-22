<?php

declare(strict_types=1);

namespace Dashworthy\Foundry\Actions;

use Dashworthy\Foundry\Concerns\EvaluatesPreconditions;
use Dashworthy\Foundry\Concerns\InteractsWithContainer;
use Dashworthy\Foundry\Data\Data;
use Dashworthy\Foundry\Queries\Query;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * A write expressed as one class: it takes exactly one {@see Data} object, runs
 * its preconditions, does the work inside a database transaction, and returns
 * whatever the work produced. Its read-side twin is {@see Query}.
 *
 * The container lifecycle (`make()`, `fake()`) and the precondition pipeline
 * (`preconditions()`, `assert()`, `permits()`, `withoutPreconditions()`) are
 * identical on both sides and live in {@see InteractsWithContainer} and
 * {@see EvaluatesPreconditions}. What is unique to the write side stays here:
 * the transaction, `withoutTransaction()`, and `rollback()`.
 *
 * `handle()` is declared here as `@method` rather than as a real abstract
 * method so a concrete action can typehint its own `{Name}Data` —
 * `handle(PublishPostData $data)`, not `handle(Data $data)`. PHP forbids
 * narrowing a parameter type in an override, so an abstract `handle(Data $data)`
 * here would fatal every subclass that named its real data class, forcing all of
 * them to widen to the base type and restate the true type in a docblock. The
 * annotation keeps the narrow type in the signature, where a wrong argument is a
 * `TypeError` at the boundary instead of an undefined-property error midway
 * through the work.
 *
 * The trade is that a subclass missing `handle()` no longer fatals at
 * class-declaration time; it fails on first `execute()`. Applications should
 * buy that back with an architecture test asserting every `Action` subclass
 * declares `handle()`.
 *
 * @template TData of Data
 * @template TReturn
 *
 * @method TReturn handle(TData $data) Do the work. Runs inside the transaction execute() owns.
 */
abstract class Action
{
    /** @use EvaluatesPreconditions<TData> */
    use EvaluatesPreconditions;

    use InteractsWithContainer;

    /**
     * Whether execute() wraps handle() in a database transaction. A transaction
     * is the baseline for every action; a call site drops it for one call with
     * withoutTransaction(), and execute() turns it back on when that call ends.
     */
    private bool $withinTransaction = true;

    /**
     * Skip the database transaction for this one call, then execute as usual:
     * `SomeAction::make()->withoutTransaction()->execute($data)`.
     *
     * A transaction is the baseline, so most actions never touch this. Reach for
     * it only when `handle()` calls an external service mid-flight — holding a
     * transaction open across a network round-trip is itself the bug — or when a
     * caught constraint violation must not abort a surrounding transaction. The
     * opt-out lives on the call, not the class, so it sits with the caller that
     * set up the external work. It lasts for that one call: execute() turns the
     * transaction back on when the call ends, whether it returns, is refused or
     * throws, so a reused instance, such as a container singleton, runs its next
     * call in a transaction.
     */
    public function withoutTransaction(): static
    {
        $this->withinTransaction = false;

        return $this;
    }

    /**
     * Invoked when handle() throws, after the transaction has rolled back,
     * before the exception rethrows. Override to undo non-transactional side
     * effects handle() may have already caused — an external charge, a
     * third-party API call. State needed here (e.g. a charge ID) should be
     * captured as an instance property during handle(), the same way $this
     * reaches across both methods for anything else.
     *
     * Takes no params: this method has a body to override, so PHP's ban on
     * narrowing a parameter type would force every override back to the base
     * `Data` type — the exact widening `handle()` exists to avoid. Anything a
     * rollback needs, including the data itself, is captured as an instance
     * property during `handle()`.
     */
    protected function rollback(): void
    {
        //
    }

    /**
     * Whether execute() runs the preconditions inside the transaction, just
     * before handle(), rather than before the transaction opens. Override to
     * return `true` when a precondition reads the rows handle() then writes and
     * must hold them: a `lockForUpdate()` read inside the transaction keeps its
     * lock until the transaction commits, so two calls that race take turns and
     * the second sees what the first wrote. Read before the transaction opens,
     * the same check would pass for both.
     *
     * It is the class's decision, not the call's, because whether a check must
     * hold its rows is part of the rule it enforces. A refusal inside the
     * transaction rolls it back and propagates unchanged; handle() never runs,
     * so rollback() is not called. With withoutTransaction() the action opens
     * no transaction, so the preconditions run just before handle(); with
     * withoutPreconditions() they do not run at all. permits() evaluates them
     * outside the action's transaction, as it only decides whether a control
     * shows.
     *
     * What the transaction covers, and what it does not:
     *
     * - Only reads on the default connection. execute() opens the transaction
     *   with DB::transaction(), which uses the default connection, so a
     *   precondition that reads through another connection reads outside it,
     *   and its lock ends with its own statement.
     * - Inside a transaction the caller already opened, every read joins the
     *   caller's transaction. The locks that permits() takes, and those the
     *   preconditions take under withoutTransaction(), then last until the
     *   caller commits. Outside one, they end with their own statements.
     * - On a nested call the action's transaction is a savepoint in the
     *   caller's. A lock wait timeout or deadlock inside it then comes out as
     *   Laravel's Illuminate\Database\DeadlockException, with the original as
     *   its previous exception, not unchanged: Laravel's ManagesTransactions
     *   rolls back to the savepoint and wraps it. At the top level the
     *   original propagates unchanged.
     */
    protected function assertsWithinTransaction(): bool
    {
        return false;
    }

    /**
     * Assert the preconditions, then run handle() inside a transaction. No
     * subclass can run handle() before the assert or outside the transaction;
     * `final` because that is the guarantee this class exists to provide. A
     * subclass chooses only where the assert falls: before the transaction
     * opens by default, or, when assertsWithinTransaction() returns true,
     * inside it as its first step, still before handle(). The call-site
     * opt-outs, withoutTransaction() and withoutPreconditions(), last for this
     * one call. Nesting is supported: an inner action's transaction becomes a
     * savepoint inside the caller's.
     *
     * @param  TData  $data
     * @return TReturn
     *
     * @throws Throwable Whatever a refusing precondition throws.
     */
    final public function execute(Data $data): mixed
    {
        // Set once handle() starts, so a refusal, before or inside the
        // transaction, does not call rollback(): there is nothing of handle()'s
        // to undo.
        $handling = false;

        try {
            $assertsWithin = $this->withinTransaction && $this->assertsWithinTransaction();

            if (! $assertsWithin) {
                $this->assert($data);
            }

            $work = function () use ($data, $assertsWithin, &$handling): mixed {
                if ($assertsWithin) {
                    $this->assert($data);
                }

                $handling = true;

                return $this->handle($data);
            };

            /** @var TReturn $returned */
            $returned = $this->withinTransaction ? DB::transaction($work) : $work();
        } catch (Throwable $e) {
            if ($handling) {
                try {
                    $this->rollback();
                } catch (Throwable $rollbackException) {
                    report($rollbackException);
                }
            }

            throw $e;
        } finally {
            // The opt-outs last for this one call. Turn them back on however
            // it ended, so a reused instance, such as a container singleton,
            // does not carry them into its next call.
            $this->withinTransaction = true;
            $this->evaluatesPreconditions = true;
        }

        return $returned;
    }

    /**
     * Resolve from the container and run in one call. Sugar for
     * `static::make()->execute($data)` at a call site that has no reason to
     * hold the instance. Runs inside a transaction — a call that needs to opt
     * out reaches for `make()->withoutTransaction()->execute()` instead.
     *
     * @param  TData  $data
     * @return TReturn
     *
     * @throws Throwable Whatever a refusing precondition throws.
     */
    public static function run(Data $data): mixed
    {
        return static::make()->execute($data);
    }
}
