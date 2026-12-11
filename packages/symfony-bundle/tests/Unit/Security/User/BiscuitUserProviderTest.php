<?php

declare(strict_types=1);

namespace Biscuit\BiscuitBundle\Tests\Unit\Security\User;

use Biscuit\BiscuitBundle\Security\User\BiscuitUser;
use Biscuit\BiscuitBundle\Security\User\BiscuitUserProvider;
use Biscuit\BiscuitBundle\Test\BiscuitTestTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;

#[CoversClass(BiscuitUserProvider::class)]
final class BiscuitUserProviderTest extends TestCase
{
    use BiscuitTestTrait;

    protected function tearDown(): void
    {
        self::resetTestKeyPair();
    }

    #[Test]
    public function itSupportsBiscuitUsersOnly(): void
    {
        $provider = new BiscuitUserProvider();

        self::assertTrue($provider->supportsClass(BiscuitUser::class));
        self::assertFalse($provider->supportsClass(InMemoryUser::class));
    }

    #[Test]
    public function itRejectsABiscuitUserRestoredFromTheSession(): void
    {
        $user = unserialize(serialize(new BiscuitUser($this->createTestToken(), 'alice')));
        self::assertInstanceOf(BiscuitUser::class, $user);

        $this->expectException(UserNotFoundException::class);

        (new BiscuitUserProvider())->refreshUser($user);
    }

    #[Test]
    public function itRefusesToRefreshAnotherUserClass(): void
    {
        $this->expectException(UnsupportedUserException::class);

        (new BiscuitUserProvider())->refreshUser(new InMemoryUser('alice', null));
    }

    #[Test]
    public function itCannotLoadAUserByIdentifier(): void
    {
        $this->expectException(UserNotFoundException::class);

        (new BiscuitUserProvider())->loadUserByIdentifier('alice');
    }
}
