<?php

declare(strict_types=1);

namespace Biscuit\Auth;

use Error;
use ValueError;

/**
 * Datalog run limits for one call to {@see Authorizer::authorize()},
 * {@see Authorizer::query()}, {@see Authorizer::queryAll()} or
 * {@see Authorizer::queryExactlyOne()}.
 *
 * They replace the limits of {@see AuthorizerBuilder::setLimits()} for this
 * call only. Arguments left null keep the value set on the builder:
 *
 * ```php
 * $authorizer->authorize(new AuthorizerLimits(maxTime: 0.05));
 * ```
 *
 * The limits of the builder are shared by all the calls on an authorizer.
 * These limits do not count the time and the steps of the previous calls.
 *
 * The engine generates facts once, during the first call that completes.
 * `maxFacts` and `maxIterations` have no effect on the next calls. For a
 * query, `maxTime` limits this generation, not the query itself: use
 * `maxSteps` to limit both.
 */
class AuthorizerLimits
{
    /**
     * @param int|null $maxFacts Maximum number of facts the engine may generate.
     * @param int|null $maxIterations Maximum number of inference iterations.
     * @param float|null $maxTime Maximum engine time in seconds.
     * @param int|null $maxSteps Maximum number of evaluation steps.
     *
     * @throws ValueError If a value is negative or not finite.
     */
    public function __construct(
        ?int $maxFacts = null,
        ?int $maxIterations = null,
        ?float $maxTime = null,
        ?int $maxSteps = null,
    ) {
        throw new Error(
            'Biscuit\Auth\AuthorizerLimits::__construct() should be implemented by the biscuit_php extension.',
        );
    }
}
