<?php

declare(strict_types=1);

namespace Biscuit\BiscuitBundle\Tests\Unit\Security\Authenticator\Token;

use Biscuit\BiscuitBundle\Security\Authenticator\Token\BiscuitPostAuthenticationToken;
use Biscuit\BiscuitBundle\Test\BiscuitTestTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\User\InMemoryUser;

#[CoversClass(BiscuitPostAuthenticationToken::class)]
final class BiscuitPostAuthenticationTokenTest extends TestCase
{
    use BiscuitTestTrait;

    protected function tearDown(): void
    {
        self::resetTestKeyPair();
    }

    #[Test]
    public function itCarriesTheBiscuit(): void
    {
        $biscuit = $this->createTestToken();

        $token = new BiscuitPostAuthenticationToken(new InMemoryUser('alice', null), 'main', [], $biscuit);

        self::assertSame($biscuit, $token->getBiscuit());
    }

    #[Test]
    public function itDropsTheBiscuitWhenStoredInTheSession(): void
    {
        $token = new BiscuitPostAuthenticationToken(
            new InMemoryUser('alice', null, ['ROLE_MEMBER']),
            'main',
            ['ROLE_MEMBER'],
            $this->createTestToken(),
        );

        $restored = unserialize(serialize($token));

        self::assertInstanceOf(BiscuitPostAuthenticationToken::class, $restored);
        self::assertNull($restored->getBiscuit());
        self::assertSame('alice', $restored->getUserIdentifier());
        self::assertSame(['ROLE_MEMBER'], $restored->getRoleNames());
    }
}
