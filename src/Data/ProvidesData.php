<?php

declare(strict_types=1);

namespace Dashworthy\Foundry\Data;

/**
 * A form request, or anything else, that builds the one final {@see Data} an
 * Action or Query takes from its own validated input and route parameters, with
 * no arguments.
 *
 * It codifies one standard: a form request turns its input into the unit's
 * `Data`, and the controller hands that straight on —
 * `return PublishPost::run($request->toData());` — with no assembly in between.
 * The request already holds everything the `Data` needs: its validated input,
 * its route parameters (`$this->route('post')`), and the authenticated user
 * (`$this->user()`). So `toData()` takes no arguments. Passing any of those back
 * in would have the controller re-hand the request what it already has, and
 * every request's `toData()` would grow its own signature that no shared
 * contract could name.
 *
 * "Final" means complete: what `toData()` returns is the argument the unit
 * takes, not a part the caller finishes off. Build the `Data` in one place —
 * here — rather than half in the request and half in the controller.
 *
 * An interface rather than a base class because a form request already extends
 * Laravel's `FormRequest`, and PHP allows only one parent. The `TData` template
 * names the `Data` subclass an implementor returns: declare
 * `@implements ProvidesData<PublishPostData>` and PHPStan reads `toData()` as
 * returning `PublishPostData`, including where the request is typed only by
 * this interface. The implementor may also narrow the native return type to
 * `toData(): PublishPostData` — PHP forbids narrowing a parameter type in an
 * override, but allows narrowing a return type.
 *
 * @template TData of Data
 */
interface ProvidesData
{
    /**
     * Build the one `Data` the unit takes from this object's own validated input
     * and route parameters.
     *
     * @return TData
     */
    public function toData(): Data;
}
