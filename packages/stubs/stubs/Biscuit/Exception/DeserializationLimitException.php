<?php

declare(strict_types=1);

namespace Biscuit\Exception;

/**
 * Thrown by {@see \Biscuit\Auth\Biscuit::fromBase64()},
 * {@see \Biscuit\Auth\Biscuit::fromBytes()} and
 * {@see \Biscuit\Auth\UnverifiedBiscuit::fromBase64()} when the token does
 * not respect the {@see \Biscuit\Auth\DeserializationLimits} it was
 * deserialized with.
 *
 * The message names the limit and, for a limit on a block, the index of the
 * block (0 is the authority block).
 */
class DeserializationLimitException extends FormatException
{
    private function __construct() {}
}
