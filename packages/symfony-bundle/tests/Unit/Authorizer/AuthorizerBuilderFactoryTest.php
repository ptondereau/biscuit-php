<?php

declare(strict_types=1);

namespace Biscuit\BiscuitBundle\Tests\Unit\Authorizer;

use Biscuit\BiscuitBundle\Authorizer\AuthorizerBuilderFactory;
use Biscuit\BiscuitBundle\Token\Template\Applier;
use Biscuit\Exception\RunLimitException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(AuthorizerBuilderFactory::class)]
final class AuthorizerBuilderFactoryTest extends TestCase
{
    #[Test]
    public function itAddsTheCurrentTimeToEveryBuilder(): void
    {
        $factory = new AuthorizerBuilderFactory();

        self::assertMatchesRegularExpression(
            '/time\(\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\)/',
            (string) $factory->create('credit'),
        );
    }

    #[Test]
    public function itAppliesTheFactTemplateNamedAfterThePolicy(): void
    {
        $factory = new AuthorizerBuilderFactory(
            new Applier(),
            ['credit' => ['facts' => ['amount({amount})']]],
        );

        self::assertStringContainsString('amount(50)', (string) $factory->create('credit', ['amount' => 50]));
    }

    #[Test]
    public function itIgnoresTemplatesNamedAfterAnotherPolicy(): void
    {
        $factory = new AuthorizerBuilderFactory(
            new Applier(),
            ['credit' => ['facts' => ['amount({amount})']]],
        );

        self::assertStringNotContainsString('amount', (string) $factory->create('debit', ['amount' => 50]));
    }

    /**
     * @param array{max_facts?: int, max_iterations?: int, max_time?: float, max_steps?: int} $runLimits
     */
    #[Test]
    #[DataProvider('runLimits')]
    public function itAppliesTheRunLimits(array $runLimits, int $code): void
    {
        $builder = (new AuthorizerBuilderFactory(runLimits: $runLimits + ['max_time' => 10.0]))->create('credit');
        $builder->addCode('a(1); a(2); b($x) <- a($x); allow if b(1)');

        $this->expectException(RunLimitException::class);
        $this->expectExceptionCode($code);

        $builder->buildUnauthenticated()->authorize();
    }

    /**
     * @return iterable<string, array{array<string, int|float>, int}>
     */
    public static function runLimits(): iterable
    {
        yield 'max_facts' => [['max_facts' => 1], 1];
        yield 'max_iterations' => [['max_iterations' => 1], 2];
        yield 'max_time' => [['max_time' => 0.0], 3];
        yield 'max_steps' => [['max_steps' => 1], 4];
    }

    #[Test]
    public function itThrowsWhenATemplateParameterIsMissing(): void
    {
        $factory = new AuthorizerBuilderFactory(
            new Applier(),
            ['credit' => ['facts' => ['amount({amount})']]],
        );

        $this->expectExceptionMessage('Missing parameters: ["amount"]');

        $factory->create('credit');
    }
}
