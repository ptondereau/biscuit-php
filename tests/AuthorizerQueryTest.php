<?php

declare(strict_types=1);

namespace Biscuit\Tests;

use Biscuit\Auth\Authorizer;
use Biscuit\Auth\AuthorizerBuilder;
use Biscuit\Auth\BiscuitBuilder;
use Biscuit\Auth\BlockBuilder;
use Biscuit\Auth\Fact;
use Biscuit\Auth\PrivateKey;
use Biscuit\Auth\Rule;
use Biscuit\Exception\RunLimitException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class AuthorizerQueryTest extends TestCase
{
    #[Test]
    public function queryAllSeesFactsOfEveryBlock(): void
    {
        $rule = new Rule('data($group) <- group($group)');

        static::assertSame([], self::authorizer()->query($rule));
        static::assertSame(
            ['data("admin")'],
            array_map(static fn(Fact $fact): string => (string) $fact, self::authorizer()->queryAll($rule)),
        );
    }

    #[Test]
    public function queryExactlyOneReturnsTheFact(): void
    {
        $fact = self::authorizer()->queryExactlyOne(new Rule('data($user) <- user($user)'));

        static::assertSame('data("alice")', (string) $fact);
    }

    #[Test]
    #[DataProvider('unexpectedResults')]
    public function queryExactlyOneRejectsAnotherNumberOfFacts(string $rule): void
    {
        $authorizer = self::authorizer();

        $this->expectException(RunLimitException::class);
        $this->expectExceptionCode(0);

        $authorizer->queryExactlyOne(new Rule($rule));
    }

    public static function unexpectedResults(): iterable
    {
        yield 'none' => ['data($group) <- group($group)'];
        yield 'two' => ['data($right) <- right($right)'];
    }

    #[Test]
    public function elapsedStepsCountsTheEvaluation(): void
    {
        $authorizer = self::authorizer();

        static::assertSame(0, $authorizer->elapsedSteps());
        $authorizer->authorize();
        static::assertGreaterThan(0, $authorizer->elapsedSteps());
    }

    private static function authorizer(): Authorizer
    {
        $token = (new BiscuitBuilder('user("alice"); right("read"); right("write")'))->build(PrivateKey::generate());

        return (new AuthorizerBuilder('allow if user("alice")'))->build($token->append(
            new BlockBuilder('group("admin")'),
        ));
    }
}
