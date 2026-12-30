<?php

declare(strict_types=1);

namespace Biscuit\Auth;

use Biscuit\Exception\Base64Exception;
use Biscuit\Exception\BuilderStateException;
use Biscuit\Exception\BytesException;
use Biscuit\Exception\ThirdPartyException;
use Error;
use SensitiveParameter;

/**
 * A request sent to a third party so it can add a signed block to a token
 * without seeing its content.
 *
 * ```php
 * $serializedRequest = $token->thirdPartyRequest()->toBase64();
 *
 * // On the third party side
 * $request = ThirdPartyRequest::fromBase64($serializedRequest);
 * $block = new BlockBuilder();
 * $block->addCode('external_fact({fact})', ['fact' => '56']);
 * $serializedBlock = $request->createBlock($thirdPartyKey, $block)->toBase64();
 *
 * // Back on the token holder side
 * $thirdPartyBlock = ThirdPartyBlock::fromBase64($serializedBlock);
 * $token = $token->appendThirdParty($thirdPartyPublicKey, $thirdPartyBlock);
 * ```
 */
class ThirdPartyRequest
{
    /**
     * Instances are obtained through {@see Biscuit::thirdPartyRequest()},
     * {@see ThirdPartyRequest::fromBase64()} or
     * {@see ThirdPartyRequest::fromBytes()}.
     */
    private function __construct() {}

    /**
     * Deserializes a request from raw bytes (binary string).
     *
     * @throws BytesException If the input is not a valid request.
     */
    public static function fromBytes(string $data): ThirdPartyRequest
    {
        throw new Error(
            'Biscuit\Auth\ThirdPartyRequest::fromBytes() should be implemented by the biscuit_php extension.',
        );
    }

    /**
     * Deserializes a request from a URL-safe base64 string.
     *
     * @throws Base64Exception If the input is not a valid request.
     */
    public static function fromBase64(string $data): ThirdPartyRequest
    {
        throw new Error(
            'Biscuit\Auth\ThirdPartyRequest::fromBase64() should be implemented by the biscuit_php extension.',
        );
    }

    /**
     * Serializes the request to raw bytes.
     *
     * @return list<int>
     *
     * @throws BuilderStateException If the request has already been consumed.
     * @throws BytesException If the request cannot be serialized.
     */
    public function toBytes(): array
    {
        throw new Error(
            'Biscuit\Auth\ThirdPartyRequest::toBytes() should be implemented by the biscuit_php extension.',
        );
    }

    /**
     * Serializes the request to a URL-safe base64 string.
     *
     * @throws BuilderStateException If the request has already been consumed.
     * @throws Base64Exception If the request cannot be serialized.
     */
    public function toBase64(): string
    {
        throw new Error(
            'Biscuit\Auth\ThirdPartyRequest::toBase64() should be implemented by the biscuit_php extension.',
        );
    }

    /**
     * Creates a {@see ThirdPartyBlock} signed with the third party's
     * private key.
     *
     * The request is consumed by this call: calling it a second time throws
     * a {@see BuilderStateException}.
     *
     * @throws BuilderStateException If the request or $block has already been consumed.
     * @throws ThirdPartyException If the block cannot be created.
     */
    public function createBlock(#[SensitiveParameter] PrivateKey $private_key, BlockBuilder $block): ThirdPartyBlock
    {
        throw new Error(
            'Biscuit\Auth\ThirdPartyRequest::createBlock() should be implemented by the biscuit_php extension.',
        );
    }
}
