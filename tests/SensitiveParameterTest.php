<?php

declare(strict_types=1);

namespace Biscuit\Tests;

use Biscuit\Auth\AuthorizerBuilder;
use Biscuit\Auth\Biscuit;
use Biscuit\Auth\BiscuitBuilder;
use Biscuit\Auth\KeyPair;
use Biscuit\Auth\PrivateKey;
use Biscuit\Auth\ThirdPartyRequest;
use Biscuit\Auth\UnverifiedBiscuit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionParameter;
use SensitiveParameter;

class SensitiveParameterTest extends TestCase
{
    /**
     * @param class-string $class
     */
    #[Test]
    #[RequiresPhp('>= 8.2')]
    #[DataProvider('sensitiveParameters')]
    public function parameterIsSensitive(string $class, string $method, string $parameter): void
    {
        $reflection = new ReflectionParameter([$class, $method], $parameter);

        static::assertCount(1, $reflection->getAttributes(SensitiveParameter::class));
    }

    /**
     * @return iterable<string, array{class-string, string, string}>
     */
    public static function sensitiveParameters(): iterable
    {
        yield 'PrivateKey::__construct' => [PrivateKey::class, '__construct', 'data'];
        yield 'PrivateKey::fromBytes' => [PrivateKey::class, 'fromBytes', 'data'];
        yield 'PrivateKey::fromPem' => [PrivateKey::class, 'fromPem', 'pem'];
        yield 'PrivateKey::fromDer' => [PrivateKey::class, 'fromDer', 'der'];
        yield 'KeyPair::fromPrivateKey' => [KeyPair::class, 'fromPrivateKey', 'private_key'];
        yield 'BiscuitBuilder::build' => [BiscuitBuilder::class, 'build', 'root'];
        yield 'AuthorizerBuilder::build' => [AuthorizerBuilder::class, 'build', 'token'];
        yield 'Biscuit::fromBytes' => [Biscuit::class, 'fromBytes', 'data'];
        yield 'Biscuit::fromBase64' => [Biscuit::class, 'fromBase64', 'data'];
        yield 'UnverifiedBiscuit::fromBytes' => [UnverifiedBiscuit::class, 'fromBytes', 'data'];
        yield 'UnverifiedBiscuit::fromBase64' => [UnverifiedBiscuit::class, 'fromBase64', 'data'];
        yield 'ThirdPartyRequest::createBlock' => [ThirdPartyRequest::class, 'createBlock', 'private_key'];
    }
}
