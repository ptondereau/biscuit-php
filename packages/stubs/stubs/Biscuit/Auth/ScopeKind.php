<?php

declare(strict_types=1);

namespace Biscuit\Auth;

/**
 * Kind of a trusted scope, for {@see BlockLimits} `$allowedTrustingScopes`.
 */
enum ScopeKind
{
    /** `trusting authority` */
    case Authority;

    /** `trusting previous` */
    case Previous;

    /** `trusting ed25519/<key>`. `PublicKey(Ed25519)` in biscuit-auth. */
    case Ed25519PublicKey;

    /** `trusting secp256r1/<key>`. `PublicKey(Secp256r1)` in biscuit-auth. */
    case Secp256r1PublicKey;

    /** `trusting secp384r1/<key>`. `PublicKey(Secp384r1)` in biscuit-auth. */
    case Secp384r1PublicKey;
}
