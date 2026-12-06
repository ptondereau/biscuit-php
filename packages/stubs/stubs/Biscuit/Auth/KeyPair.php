<?php

declare(strict_types=1);

namespace Biscuit\Auth;

use Error;
use SensitiveParameter;

/**
 * A cryptographic key pair used to sign Biscuit tokens.
 *
 * @deprecated Use {@see PrivateKey} instead: {@see PrivateKey::generate()} creates a key
 *             and {@see PrivateKey::getPublicKey()} gives its public key.
 */
class KeyPair
{
    /**
     * Generates a new random key pair. Triggers an `E_DEPRECATED` notice.
     *
     * @param Algorithm|null $alg Defaults to {@see Algorithm::Ed25519} when null.
     */
    public function __construct(?Algorithm $alg = null)
    {
        throw new Error('Biscuit\Auth\KeyPair::__construct() should be implemented by the biscuit_php extension.');
    }

    /**
     * Rebuilds the key pair corresponding to an existing private key. Triggers an `E_DEPRECATED` notice.
     */
    public static function fromPrivateKey(#[SensitiveParameter] PrivateKey $private_key): KeyPair
    {
        throw new Error('Biscuit\Auth\KeyPair::fromPrivateKey() should be implemented by the biscuit_php extension.');
    }

    public function getPublicKey(): PublicKey
    {
        throw new Error('Biscuit\Auth\KeyPair::getPublicKey() should be implemented by the biscuit_php extension.');
    }

    public function getPrivateKey(): PrivateKey
    {
        throw new Error('Biscuit\Auth\KeyPair::getPrivateKey() should be implemented by the biscuit_php extension.');
    }
}
