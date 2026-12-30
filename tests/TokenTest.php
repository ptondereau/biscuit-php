<?php

declare(strict_types=1);

namespace Biscuit\Tests;

use Biscuit\Auth\Biscuit;
use Biscuit\Auth\BiscuitBuilder;
use Biscuit\Auth\BlockBuilder;
use Biscuit\Auth\DeserializationLimits;
use Biscuit\Auth\PrivateKey;
use Biscuit\Auth\PublicKey;
use Biscuit\Auth\UnverifiedBiscuit;
use Biscuit\Exception\BiscuitBuildException;
use Biscuit\Exception\BlockAppendException;
use Biscuit\Exception\BytesException;
use Biscuit\Exception\DeserializationLimitException;
use Biscuit\Exception\SnapshotException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TokenTest extends TestCase
{
    private const ROOT = 'ed25519-private/12aca40167fbdd1a11037e9fd440e3d510d9d9dea70a6646aa4aaf84d718d75a';

    public static function tokens(): iterable
    {
        $token = self::token();

        yield 'verified' => [$token];
        yield 'unverified' => [UnverifiedBiscuit::fromBase64($token->toBase64())];
    }

    #[Test]
    #[DataProvider('tokens')]
    public function sealedTokenKeepsItsBlocks(Biscuit|UnverifiedBiscuit $token): void
    {
        $sealed = Biscuit::fromBase64($token->seal()->toBase64(), self::root()->getPublicKey());

        static::assertSame($token->blockSource(0), $sealed->blockSource(0));
        static::assertSame($token->revocationIds(), $sealed->revocationIds());
    }

    #[Test]
    #[DataProvider('tokens')]
    public function sealedTokenRejectsBlock(Biscuit|UnverifiedBiscuit $token): void
    {
        $sealed = $token->seal();

        $this->expectException(BlockAppendException::class);
        $this->expectExceptionMessage('tried to append a block to a sealed token');

        $sealed->append(new BlockBuilder('group("admin")'));
    }

    #[Test]
    #[DataProvider('tokens')]
    public function sealedTokenCannotBeSealedAgain(Biscuit|UnverifiedBiscuit $token): void
    {
        $sealed = $token->seal();

        $this->expectException(BiscuitBuildException::class);
        $this->expectExceptionMessage('tried to seal an already sealed token');

        $sealed->seal();
    }

    #[Test]
    #[DataProvider('tokens')]
    public function rootKeyIdIsReadFromTheToken(Biscuit|UnverifiedBiscuit $token): void
    {
        static::assertSame(7, $token->rootKeyId());
    }

    #[Test]
    public function rootKeyIdIsNullWhenTheTokenHasNone(): void
    {
        static::assertNull(
            (new BiscuitBuilder('user("alice")'))
                ->build(self::root())
                ->rootKeyId(),
        );
    }

    #[Test]
    public function externalPublicKeysListsOneEntryPerBlock(): void
    {
        $thirdParty = PrivateKey::generate();
        $token = self::token();
        $token = $token->appendThirdParty($thirdParty->getPublicKey(), $token->thirdPartyRequest()->createBlock(
            $thirdParty,
            new BlockBuilder('group("admin")'),
        ));
        $toHex = static fn(?PublicKey $key): ?string => $key?->toHex();
        $expected = [null, $thirdParty->getPublicKey()->toHex()];

        static::assertSame($expected, array_map($toHex, $token->externalPublicKeys()));
        static::assertSame($expected, array_map(
            $toHex,
            UnverifiedBiscuit::fromBase64($token->toBase64())->externalPublicKeys(),
        ));
    }

    #[Test]
    public function unverifiedTokenSurvivesBytesAndBase64(): void
    {
        $token = self::token();
        $unverified = UnverifiedBiscuit::fromBytes(pack('C*', ...$token->toBytes()));

        static::assertSame($token->toBytes(), $unverified->toBytes());
        static::assertSame($token->toBase64(), $unverified->toBase64());
    }

    #[Test]
    public function unverifiedTokenFromInvalidBytesThrowsBytesException(): void
    {
        $this->expectException(BytesException::class);

        UnverifiedBiscuit::fromBytes('garbage-bytes');
    }

    #[Test]
    public function unverifiedTokenFromBytesRespectsTheLimits(): void
    {
        $bytes = pack('C*', ...self::token()->toBytes());

        $this->expectException(DeserializationLimitException::class);

        UnverifiedBiscuit::fromBytes($bytes, new DeserializationLimits(maxTokenSize: 1));
    }

    #[Test]
    public function unverifiedExternalKeyOfUnknownBlockThrowsSnapshotException(): void
    {
        $unverified = UnverifiedBiscuit::fromBase64(self::token()->toBase64());

        $this->expectException(SnapshotException::class);

        $unverified->blockExternalKey(1);
    }

    private static function root(): PrivateKey
    {
        return new PrivateKey(self::ROOT);
    }

    private static function token(): Biscuit
    {
        $builder = new BiscuitBuilder('user("alice")');
        $builder->setRootKeyId(7);

        return $builder->build(self::root());
    }
}
