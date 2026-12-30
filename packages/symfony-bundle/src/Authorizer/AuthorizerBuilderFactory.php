<?php

declare(strict_types=1);

namespace Biscuit\BiscuitBundle\Authorizer;

use Biscuit\Auth\AuthorizerBuilder;
use Biscuit\BiscuitBundle\Token\Template\Applier;
use Biscuit\BiscuitBundle\Token\Template\Template;

/**
 * Single place where an authorizer is set up, so `BiscuitVoter`,
 * `BiscuitAuthenticator` and `biscuit:policy:test` use the same facts and the
 * same run limits.
 */
final class AuthorizerBuilderFactory
{
    /**
     * @param array<string, array{facts?: list<non-empty-string>, checks?: list<non-empty-string>, rules?: list<non-empty-string>}> $authorizerFactTemplates
     * @param array{max_facts?: int|null, max_iterations?: int|null, max_time?: float|null, max_steps?: int|null} $runLimits
     */
    public function __construct(
        private readonly ?Applier $applier = null,
        private readonly array $authorizerFactTemplates = [],
        private readonly array $runLimits = [],
    ) {
    }

    /**
     * The current time lets token checks reason about expiry. It can only make
     * those checks stricter, so it grants nothing on its own.
     *
     * Facts from the template named after the policy carry request context the
     * token itself cannot know (amount, geo, wallet tier, ...). An inline policy
     * matches no template name and gets the time fact alone.
     *
     * @param array<string, mixed> $params
     */
    public function create(string $policyName, array $params = []): AuthorizerBuilder
    {
        $builder = new AuthorizerBuilder();
        $builder->setTime();
        $builder->setLimits(
            maxFacts: $this->runLimits['max_facts'] ?? null,
            maxIterations: $this->runLimits['max_iterations'] ?? null,
            maxTime: $this->runLimits['max_time'] ?? null,
            maxSteps: $this->runLimits['max_steps'] ?? null,
        );

        if (null === $this->applier || !isset($this->authorizerFactTemplates[$policyName])) {
            return $builder;
        }

        $this->applier->populate(
            $builder,
            Template::fromArray($this->authorizerFactTemplates[$policyName]),
            $params,
        );

        return $builder;
    }
}
