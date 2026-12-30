<?php

declare(strict_types=1);

namespace Biscuit\Tests;

use Biscuit\Auth\Authorizer;
use Biscuit\Auth\AuthorizerBuilder;
use Biscuit\Auth\AuthorizerLimits;
use Biscuit\Auth\Rule;
use Biscuit\Exception\RunLimitException;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ValueError;

class AuthorizerLimitsTest extends TestCase
{
    /**
     * @param Closure(Authorizer, ?AuthorizerLimits): mixed $call
     */
    #[Test]
    #[DataProvider('calls')]
    public function limitsReplaceTheBuilderLimits(Closure $call): void
    {
        $authorizer = self::authorizer(maxSteps: 0);

        static::assertNotEmpty($call($authorizer, new AuthorizerLimits(maxSteps: 1000)));
    }

    /**
     * @param Closure(Authorizer, ?AuthorizerLimits): mixed $call
     */
    #[Test]
    #[DataProvider('calls')]
    public function limitsInterruptTheCall(Closure $call): void
    {
        $authorizer = self::authorizer();

        $this->expectException(RunLimitException::class);
        $this->expectExceptionCode(4);

        $call($authorizer, new AuthorizerLimits(maxSteps: 0));
    }

    /**
     * @param Closure(Authorizer, ?AuthorizerLimits): mixed $call
     */
    #[Test]
    #[DataProvider('calls')]
    public function limitsLeftNullKeepTheBuilderLimits(Closure $call): void
    {
        $authorizer = self::authorizer(maxFacts: 1);

        $this->expectException(RunLimitException::class);
        $this->expectExceptionCode(1);

        $call($authorizer, new AuthorizerLimits(maxSteps: 1000));
    }

    public static function calls(): iterable
    {
        $rule = new Rule('data($x) <- b($x)');

        yield 'authorize' => [static fn(Authorizer $a, ?AuthorizerLimits $limits) => $a->authorize($limits)];
        yield 'query' => [static fn(Authorizer $a, ?AuthorizerLimits $limits) => $a->query($rule, $limits)];
        yield 'queryAll' => [static fn(Authorizer $a, ?AuthorizerLimits $limits) => $a->queryAll($rule, $limits)];
        yield 'queryExactlyOne' => [
            static fn(Authorizer $a, ?AuthorizerLimits $limits) => $a->queryExactlyOne($rule, $limits),
        ];
    }

    /**
     * @param array<string, int|float> $limits
     */
    #[Test]
    #[DataProvider('limitCodes')]
    public function eachLimitAppliesToTheCall(array $limits, int $code): void
    {
        $authorizer = self::authorizer();

        $this->expectException(RunLimitException::class);
        $this->expectExceptionCode($code);

        $authorizer->authorize(new AuthorizerLimits(...$limits));
    }

    public static function limitCodes(): iterable
    {
        yield 'maxFacts' => [['maxFacts' => 1], 1];
        yield 'maxIterations' => [['maxIterations' => 1], 2];
        yield 'maxTime' => [['maxTime' => 0.0], 3];
        yield 'maxTime as an int' => [['maxTime' => 0], 3];
        yield 'maxSteps' => [['maxSteps' => 0], 4];
    }

    #[Test]
    public function interruptedAuthorizationCanBeRetriedWithHigherLimits(): void
    {
        $authorizer = self::authorizer(maxSteps: 0);

        try {
            $authorizer->authorize();
            static::fail('Expected the step limit to interrupt authorization.');
        } catch (RunLimitException $e) {
            static::assertSame(4, $e->getCode());
        }

        static::assertSame('allow', $authorizer->authorize(new AuthorizerLimits(maxSteps: 1000))->getKind());
    }

    #[Test]
    public function limitsDoNotOutliveTheCall(): void
    {
        $authorizer = self::authorizer(maxSteps: 0);
        $authorizer->authorize(new AuthorizerLimits(maxSteps: 1000));

        $this->expectException(RunLimitException::class);
        $this->expectExceptionCode(4);

        $authorizer->authorize();
    }

    #[Test]
    public function maxStepsCountsTheStepsOfTheCallOnly(): void
    {
        $authorizer = self::authorizer();
        $authorizer->authorize();
        $limits = new AuthorizerLimits(maxSteps: $authorizer->elapsedSteps());

        static::assertSame('allow', $authorizer->authorize($limits)->getKind());
        static::assertSame('allow', $authorizer->authorize($limits)->getKind());
    }

    #[Test]
    public function queryExactlyOneWithLimitsRejectsAnotherNumberOfFacts(): void
    {
        $authorizer = self::authorizer();

        $this->expectException(RunLimitException::class);
        $this->expectExceptionCode(0);

        $authorizer->queryExactlyOne(new Rule('data($x) <- missing($x)'), new AuthorizerLimits(maxSteps: 1000));
    }

    /**
     * @param array<string, int|float> $limits
     */
    #[Test]
    #[DataProvider('invalidLimits')]
    public function invalidLimitsAreRejected(array $limits, string $message): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage($message);

        new AuthorizerLimits(...$limits);
    }

    public static function invalidLimits(): iterable
    {
        yield 'maxFacts' => [['maxFacts' => -1], 'maxFacts must be non-negative'];
        yield 'maxIterations' => [['maxIterations' => -1], 'maxIterations must be non-negative'];
        yield 'maxTime' => [['maxTime' => -1.0], 'maxTime must be a finite, non-negative number of seconds'];
        yield 'infinite maxTime' => [['maxTime' => INF], 'maxTime must be a finite, non-negative number of seconds'];
        yield 'maxSteps' => [['maxSteps' => -1], 'maxSteps must be non-negative'];
    }

    private static function authorizer(?int $maxFacts = null, ?int $maxSteps = null): Authorizer
    {
        $builder = new AuthorizerBuilder('a(1); b($x) <- a($x); allow if b(1);');
        $builder->setLimits(maxFacts: $maxFacts, maxTime: 10.0, maxSteps: $maxSteps);

        return $builder->buildUnauthenticated();
    }
}
