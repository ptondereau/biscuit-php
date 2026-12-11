<?php

declare(strict_types=1);

namespace Biscuit\BiscuitBundle\Security\Authenticator\Token;

use Biscuit\Auth\Biscuit;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;

final class BiscuitPostAuthenticationToken extends PostAuthenticationToken
{
    private ?Biscuit $biscuit = null;

    /**
     * @param string[] $roles
     */
    public function __construct(UserInterface $user, string $firewallName, array $roles, ?Biscuit $biscuit)
    {
        parent::__construct($user, $firewallName, $roles);

        $this->biscuit = $biscuit;
    }

    public function getBiscuit(): ?Biscuit
    {
        return $this->biscuit;
    }
}
