<?php

declare(strict_types=1);

namespace Biscuit\Auth;

use Error;
use ValueError;

/**
 * Restrictions on the tokens that {@see Biscuit::fromBase64()},
 * {@see Biscuit::fromBytes()} and {@see UnverifiedBiscuit::fromBase64()}
 * accept.
 *
 * A token that goes over a limit is rejected while it is deserialized, with
 * a {@see \Biscuit\Exception\DeserializationLimitException}. With the
 * constructor, arguments left null allow everything, so restrict only what
 * you need:
 *
 * ```php
 * $limits = new DeserializationLimits(
 *     maxTokenSize: 4096,
 *     maxBlocks: 4,
 *     allowedInternalSigningAlgorithms: [Algorithm::Ed25519],
 *     attenuations: new BlockLimits(allowClosures: false),
 * );
 *
 * $token = Biscuit::fromBase64($serialized, $rootPublicKey, $limits);
 * ```
 *
 * {@see DeserializationLimits::allowNothing()} starts from limits that
 * allow nothing, so enable only what your tokens use.
 */
class DeserializationLimits
{
    /**
     * Creates limits that allow everything, except what the arguments restrict.
     *
     * @param int|null $maxTokenSize Maximum size of the serialized token, in bytes.
     * @param int|null $maxBlocks Maximum number of blocks, the authority block included.
     * @param int|null $minSignatureVersion Minimum signature version of each block.
     * @param bool|null $allowSealedTokens Whether the token may be sealed.
     * @param bool|null $allowUnsealedTokens Whether the token may be unsealed.
     * @param bool|null $allowAttenuationsWithExternalSignatures Whether attenuation blocks may be signed by a third party.
     * @param bool|null $allowAttenuationsWithoutExternalSignatures Whether attenuation blocks may be signed without a third party.
     * @param list<Algorithm>|null $allowedInternalSigningAlgorithms Algorithms allowed for the keys that sign each block and the proof of the token. An empty list allows none.
     * @param list<Algorithm>|null $allowedExternalSigningAlgorithms Algorithms allowed for the third-party keys that sign attenuation blocks. An empty list allows none.
     * @param BlockLimits|null $authority Limits for the authority block.
     * @param BlockLimits|null $attenuations Limits for each attenuation block.
     *
     * @throws ValueError If a value is negative.
     */
    public function __construct(
        ?int $maxTokenSize = null,
        ?int $maxBlocks = null,
        ?int $minSignatureVersion = null,
        ?bool $allowSealedTokens = null,
        ?bool $allowUnsealedTokens = null,
        ?bool $allowAttenuationsWithExternalSignatures = null,
        ?bool $allowAttenuationsWithoutExternalSignatures = null,
        ?array $allowedInternalSigningAlgorithms = null,
        ?array $allowedExternalSigningAlgorithms = null,
        ?BlockLimits $authority = null,
        ?BlockLimits $attenuations = null,
    ) {
        throw new Error(
            'Biscuit\Auth\DeserializationLimits::__construct() should be implemented by the biscuit_php extension.',
        );
    }

    /**
     * Creates limits that allow nothing, except what the arguments enable.
     *
     * Arguments left null allow nothing: the block limits are
     * {@see BlockLimits::allowNothing()} and the minimum signature version
     * is 1. This version rejects the ed25519 blocks that have no third-party
     * signature and no Datalog 3.3 feature: give `minSignatureVersion: 0` to
     * accept them. A future version of the extension may add limits, which
     * these limits will forbid until you enable them.
     *
     * @param int|null $maxTokenSize Maximum size of the serialized token, in bytes.
     * @param int|null $maxBlocks Maximum number of blocks, the authority block included.
     * @param int|null $minSignatureVersion Minimum signature version of each block.
     * @param bool|null $allowSealedTokens Whether the token may be sealed.
     * @param bool|null $allowUnsealedTokens Whether the token may be unsealed.
     * @param bool|null $allowAttenuationsWithExternalSignatures Whether attenuation blocks may be signed by a third party.
     * @param bool|null $allowAttenuationsWithoutExternalSignatures Whether attenuation blocks may be signed without a third party.
     * @param list<Algorithm>|null $allowedInternalSigningAlgorithms Algorithms allowed for the keys that sign each block and the proof of the token. An empty list allows none.
     * @param list<Algorithm>|null $allowedExternalSigningAlgorithms Algorithms allowed for the third-party keys that sign attenuation blocks. An empty list allows none.
     * @param BlockLimits|null $authority Limits for the authority block.
     * @param BlockLimits|null $attenuations Limits for each attenuation block.
     *
     * @throws ValueError If a value is negative.
     */
    public static function allowNothing(
        ?int $maxTokenSize = null,
        ?int $maxBlocks = null,
        ?int $minSignatureVersion = null,
        ?bool $allowSealedTokens = null,
        ?bool $allowUnsealedTokens = null,
        ?bool $allowAttenuationsWithExternalSignatures = null,
        ?bool $allowAttenuationsWithoutExternalSignatures = null,
        ?array $allowedInternalSigningAlgorithms = null,
        ?array $allowedExternalSigningAlgorithms = null,
        ?BlockLimits $authority = null,
        ?BlockLimits $attenuations = null,
    ): DeserializationLimits {
        throw new Error(
            'Biscuit\Auth\DeserializationLimits::allowNothing() should be implemented by the biscuit_php extension.',
        );
    }
}
