<?php

declare(strict_types=1);

namespace Biscuit\Tests;

use Biscuit\Auth\Algorithm;
use Biscuit\Auth\PrivateKey;
use Biscuit\Auth\PublicKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class KeySerializationTest extends TestCase
{
    public static function algorithms(): iterable
    {
        foreach (Algorithm::cases() as $algorithm) {
            yield $algorithm->name => [$algorithm];
        }
    }

    #[Test]
    #[DataProvider('algorithms')]
    public function keysKnowTheirAlgorithm(Algorithm $algorithm): void
    {
        $key = PrivateKey::generate($algorithm);

        static::assertSame($algorithm, $key->getAlgorithm());
        static::assertSame($algorithm, $key->getPublicKey()->getAlgorithm());
    }

    #[Test]
    #[DataProvider('algorithms')]
    public function keysSurvivePem(Algorithm $algorithm): void
    {
        $private = PrivateKey::generate($algorithm);
        $public = $private->getPublicKey();

        static::assertSame($private->toHex(), PrivateKey::fromPem($private->toPem())->toHex());
        static::assertSame($public->toHex(), PublicKey::fromPem($public->toPem())->toHex());
    }

    #[Test]
    #[DataProvider('algorithms')]
    public function keysSurviveDer(Algorithm $algorithm): void
    {
        $private = PrivateKey::generate($algorithm);
        $public = $private->getPublicKey();

        static::assertSame($private->toHex(), PrivateKey::fromDer(pack('C*', ...$private->toDer()))->toHex());
        static::assertSame($public->toHex(), PublicKey::fromDer(pack('C*', ...$public->toDer()))->toHex());
    }
}
