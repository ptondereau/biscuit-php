<?php

declare(strict_types=1);

namespace Biscuit\Exception;

/**
 * Thrown when a token cannot be built or sealed
 * ({@see \Biscuit\Auth\BiscuitBuilder::build()},
 * {@see \Biscuit\Auth\Biscuit::seal()},
 * {@see \Biscuit\Auth\UnverifiedBiscuit::seal()}).
 */
class BiscuitBuildException extends BuildException
{
    private function __construct() {}
}
