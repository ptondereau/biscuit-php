<?php

declare(strict_types=1);

namespace Biscuit\Tests;

use Biscuit\Auth\Biscuit;
use Biscuit\Auth\BiscuitBuilder;
use Biscuit\Auth\BlockBuilder;
use Biscuit\Auth\PrivateKey;
use Biscuit\Auth\ThirdPartyBlock;
use Biscuit\Auth\ThirdPartyRequest;
use Biscuit\Auth\UnverifiedBiscuit;
use Biscuit\Exception\Base64Exception;
use Biscuit\Exception\BytesException;
use Biscuit\Exception\ThirdPartyBlockAppendException;
use Biscuit\Exception\ThirdPartyException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ThirdPartyTest extends TestCase
{
    #[Test]
    public function requestAndBlockSurviveBase64(): void
    {
        $token = self::token();
        $thirdParty = PrivateKey::generate();

        $request = ThirdPartyRequest::fromBase64($token->thirdPartyRequest()->toBase64());
        $block = ThirdPartyBlock::fromBase64($request->createBlock($thirdParty, self::block())->toBase64());

        self::assertCarriesBlock($token->appendThirdParty($thirdParty->getPublicKey(), $block), $thirdParty);
    }

    #[Test]
    public function requestAndBlockSurviveBytes(): void
    {
        $token = self::token();
        $thirdParty = PrivateKey::generate();

        $request = ThirdPartyRequest::fromBytes(pack('C*', ...$token->thirdPartyRequest()->toBytes()));
        $block = ThirdPartyBlock::fromBytes(pack(
            'C*',
            ...$request->createBlock($thirdParty, self::block())->toBytes(),
        ));

        self::assertCarriesBlock($token->appendThirdParty($thirdParty->getPublicKey(), $block), $thirdParty);
    }

    #[Test]
    public function unverifiedTokenCarriesTheBlockOnceVerified(): void
    {
        $root = PrivateKey::generate();
        $token = (new BiscuitBuilder('user("alice")'))->build($root);
        $thirdParty = PrivateKey::generate();
        $block = $token->thirdPartyRequest()->createBlock($thirdParty, self::block());

        $unverified = UnverifiedBiscuit::fromBase64($token->toBase64())->appendThirdParty($block);

        static::assertSame($thirdParty->getPublicKey()->toHex(), $unverified->blockExternalKey(1)?->toHex());
        self::assertCarriesBlock($unverified->verify($root->getPublicKey()), $thirdParty);
    }

    #[Test]
    public function unverifiedTokenRejectsBlockOfAnotherToken(): void
    {
        $block = self::token()->thirdPartyRequest()->createBlock(PrivateKey::generate(), self::block());
        $unverified = UnverifiedBiscuit::fromBase64(self::token()->toBase64());

        $this->expectException(ThirdPartyBlockAppendException::class);

        $unverified->appendThirdParty($block);
    }

    #[Test]
    public function requestSignsSeveralBlocks(): void
    {
        $token = self::token();
        $request = $token->thirdPartyRequest();

        foreach ([PrivateKey::generate(), PrivateKey::generate()] as $thirdParty) {
            $block = $request->createBlock($thirdParty, self::block());

            self::assertCarriesBlock($token->appendThirdParty($thirdParty->getPublicKey(), $block), $thirdParty);
        }
    }

    #[Test]
    public function unverifiedTokenCreatesTheRequest(): void
    {
        $token = self::token();
        $thirdParty = PrivateKey::generate();
        $request = UnverifiedBiscuit::fromBase64($token->toBase64())->thirdPartyRequest();

        $block = $request->createBlock($thirdParty, self::block());

        self::assertCarriesBlock($token->appendThirdParty($thirdParty->getPublicKey(), $block), $thirdParty);
    }

    #[Test]
    public function sealedTokenRejectsThirdPartyBlock(): void
    {
        $token = self::token();
        $thirdParty = PrivateKey::generate();
        $block = $token->thirdPartyRequest()->createBlock($thirdParty, self::block());

        $this->expectException(ThirdPartyBlockAppendException::class);
        $this->expectExceptionMessage('tried to append a block to a sealed token');

        $token->seal()->appendThirdParty($thirdParty->getPublicKey(), $block);
    }

    #[Test]
    public function sealedTokenCannotCreateARequest(): void
    {
        $this->expectException(ThirdPartyException::class);
        $this->expectExceptionMessage('tried to append a block to a sealed token');

        self::token()->seal()->thirdPartyRequest();
    }

    #[Test]
    public function requestWithoutPreviousSignatureIsRejected(): void
    {
        $this->expectException(BytesException::class);

        ThirdPartyRequest::fromBytes('');
    }

    /** @param class-string<ThirdPartyRequest|ThirdPartyBlock> $class */
    #[Test]
    #[DataProvider('messages')]
    public function invalidBytesThrowBytesException(string $class): void
    {
        $this->expectException(BytesException::class);

        $class::fromBytes('garbage-bytes');
    }

    /** @param class-string<ThirdPartyRequest|ThirdPartyBlock> $class */
    #[Test]
    #[DataProvider('messages')]
    public function invalidBase64ThrowsBase64Exception(string $class): void
    {
        $this->expectException(Base64Exception::class);

        $class::fromBase64('not base64!');
    }

    public static function messages(): iterable
    {
        yield 'request' => [ThirdPartyRequest::class];
        yield 'block' => [ThirdPartyBlock::class];
    }

    private static function assertCarriesBlock(Biscuit $token, PrivateKey $thirdParty): void
    {
        static::assertSame(2, $token->blockCount());
        static::assertSame("group(\"admin\");\n", $token->blockSource(1));
        static::assertSame($thirdParty->getPublicKey()->toHex(), $token->blockExternalKey(1)?->toHex());
    }

    private static function token(): Biscuit
    {
        return (new BiscuitBuilder('user("alice")'))->build(PrivateKey::generate());
    }

    private static function block(): BlockBuilder
    {
        return new BlockBuilder('group("admin")');
    }
}
