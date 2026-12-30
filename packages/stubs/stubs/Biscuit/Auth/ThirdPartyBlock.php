<?php

declare(strict_types=1);

namespace Biscuit\Auth;

use Biscuit\Exception\Base64Exception;
use Biscuit\Exception\BytesException;
use Error;

/**
 * Signed third-party block content.
 *
 * It must be integrated into the token that created the originating
 * {@see ThirdPartyRequest} using {@see Biscuit::appendThirdParty()}.
 */
class ThirdPartyBlock
{
    /**
     * Instances are obtained through {@see ThirdPartyRequest::createBlock()},
     * {@see ThirdPartyBlock::fromBase64()} or
     * {@see ThirdPartyBlock::fromBytes()}.
     */
    private function __construct() {}

    /**
     * Deserializes a block from raw bytes (binary string).
     *
     * @throws BytesException If the input is not a valid block.
     */
    public static function fromBytes(string $data): ThirdPartyBlock
    {
        throw new Error(
            'Biscuit\Auth\ThirdPartyBlock::fromBytes() should be implemented by the biscuit_php extension.',
        );
    }

    /**
     * Deserializes a block from a URL-safe base64 string.
     *
     * @throws Base64Exception If the input is not a valid block.
     */
    public static function fromBase64(string $data): ThirdPartyBlock
    {
        throw new Error(
            'Biscuit\Auth\ThirdPartyBlock::fromBase64() should be implemented by the biscuit_php extension.',
        );
    }

    /**
     * Serializes the block to raw bytes.
     *
     * @return list<int>
     *
     * @throws BytesException If the block cannot be serialized.
     */
    public function toBytes(): array
    {
        throw new Error('Biscuit\Auth\ThirdPartyBlock::toBytes() should be implemented by the biscuit_php extension.');
    }

    /**
     * Serializes the block to a URL-safe base64 string.
     *
     * @throws Base64Exception If the block cannot be serialized.
     */
    public function toBase64(): string
    {
        throw new Error('Biscuit\Auth\ThirdPartyBlock::toBase64() should be implemented by the biscuit_php extension.');
    }
}
