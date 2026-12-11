<?php

declare(strict_types=1);

namespace Biscuit\BiscuitBundle\Security\User;

use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @implements UserProviderInterface<BiscuitUser>
 */
final class BiscuitUserProvider implements UserProviderInterface
{
    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof BiscuitUser) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        throw new UserNotFoundException('A BiscuitUser is not restored from the session: every request must carry its token.');
    }

    public function supportsClass(string $class): bool
    {
        return BiscuitUser::class === $class;
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        throw new UserNotFoundException('A BiscuitUser is only built from a verified token.');
    }
}
