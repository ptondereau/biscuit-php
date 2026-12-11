<?php

declare(strict_types=1);

namespace Biscuit\Tests;

use Biscuit\Auth\Algorithm;
use Biscuit\Auth\BinaryOpKind;
use Biscuit\Auth\Biscuit;
use Biscuit\Auth\BiscuitBuilder;
use Biscuit\Auth\BlockBuilder;
use Biscuit\Auth\BlockLimits;
use Biscuit\Auth\CheckKind;
use Biscuit\Auth\DeserializationLimits;
use Biscuit\Auth\MapKeyType;
use Biscuit\Auth\PrivateKey;
use Biscuit\Auth\ScopeKind;
use Biscuit\Auth\TermType;
use Biscuit\Auth\UnaryOpKind;
use Biscuit\Auth\UnverifiedBiscuit;
use Biscuit\Exception\BiscuitException;
use Biscuit\Exception\DeserializationLimitException;
use Biscuit\Exception\FormatException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ValueError;

class DeserializationLimitsTest extends TestCase
{
    private const AUTHORITY = <<<'DATALOG'
        user("alice");
        payload(hex:01, [1, 2], {3, 4}, {"a": 1});
        admin($user) <- user($user);
        check if user($user), $user.length() > 0 trusting {issuer};
        DATALOG;

    #[Test]
    public function deserializationLimitExceptionExtendsFormatExceptionAndBiscuitException(): void
    {
        static::assertTrue(is_subclass_of(DeserializationLimitException::class, FormatException::class));
        static::assertTrue(is_subclass_of(DeserializationLimitException::class, BiscuitException::class));
    }

    #[Test]
    public function tokenWithinTheLimitsIsDeserialized(): void
    {
        $root = PrivateKey::generate();
        $token = self::token($root);
        $limits = new DeserializationLimits(
            maxBlocks: 3,
            allowedInternalSigningAlgorithms: [Algorithm::Ed25519],
            allowedExternalSigningAlgorithms: [Algorithm::Ed25519],
            authority: new BlockLimits(maxFacts: 2, maxRules: 1, maxChecks: 1),
            attenuations: new BlockLimits(maxFacts: 1, maxChecks: 1),
        );

        static::assertSame(3, Biscuit::fromBytes(self::bytes($token), $root->getPublicKey(), $limits)->blockCount());
        static::assertSame(3, Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits)->blockCount());
        static::assertSame(3, UnverifiedBiscuit::fromBase64($token->toBase64(), $limits)->blockCount());
    }

    #[Test]
    public function secp384r1TokenIsDeserializedWhenOnlySecp384r1IsAllowed(): void
    {
        $root = PrivateKey::generate(Algorithm::Secp384r1);
        $token = (new BiscuitBuilder('user("alice");'))->build($root);
        $limits = new DeserializationLimits(allowedInternalSigningAlgorithms: [Algorithm::Secp384r1]);

        static::assertSame(1, Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits)->blockCount());
    }

    #[Test]
    public function secp384r1ThirdPartyBlockIsDeserializedWhenOnlySecp384r1IsAllowed(): void
    {
        $root = PrivateKey::generate();
        $thirdParty = PrivateKey::generate(Algorithm::Secp384r1);
        $scope = ['issuer' => $thirdParty->getPublicKey()];
        $token = (new BiscuitBuilder('check if external(true) trusting {issuer};', [], $scope))->build($root);
        $token = $token->appendThirdParty($thirdParty->getPublicKey(), $token->thirdPartyRequest()->createBlock(
            $thirdParty,
            new BlockBuilder('external(true);'),
        ));
        $limits = new DeserializationLimits(
            allowedExternalSigningAlgorithms: [Algorithm::Secp384r1],
            authority: new BlockLimits(allowedTrustingScopes: [ScopeKind::Secp384r1PublicKey]),
        );

        static::assertSame(2, Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits)->blockCount());
    }

    #[Test]
    public function defaultLimitsAllowEverything(): void
    {
        $root = PrivateKey::generate();
        $token = self::token($root);

        static::assertSame(
            3,
            Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), new DeserializationLimits())->blockCount(),
        );
    }

    #[Test]
    #[DataProvider('tokenLimits')]
    public function tokenOverALimitThrowsDeserializationLimitException(array $limits, string $message): void
    {
        $root = PrivateKey::generate();
        $token = self::token($root);

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage($message);

        Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), new DeserializationLimits(...$limits));
    }

    public static function tokenLimits(): iterable
    {
        yield 'token size' => [['maxTokenSize' => 16], 'the token is too large'];
        yield 'block count' => [['maxBlocks' => 2], 'the token contains too many blocks'];
        yield 'unsealed tokens' => [['allowUnsealedTokens' => false], 'unsealed tokens are not allowed'];
        yield 'signature version' => [
            ['minSignatureVersion' => 99],
            'a block uses a signature version which is too low',
        ];
        yield 'attenuations with external signatures' => [
            ['allowAttenuationsWithExternalSignatures' => false],
            'block 2 exceeds the deserialization limits: attenuation blocks with external signatures are not allowed',
        ];
        yield 'attenuations without external signatures' => [
            ['allowAttenuationsWithoutExternalSignatures' => false],
            'block 1 exceeds the deserialization limits: attenuation blocks without external signatures are not allowed',
        ];
        yield 'internal signing algorithms' => [
            ['allowedInternalSigningAlgorithms' => [Algorithm::Secp256r1]],
            'a block is signed with an algorithm which is not allowed',
        ];
        yield 'no internal signing algorithm' => [
            ['allowedInternalSigningAlgorithms' => []],
            'a block is signed with an algorithm which is not allowed',
        ];
        yield 'external signing algorithms' => [
            ['allowedExternalSigningAlgorithms' => [Algorithm::Secp256r1]],
            'a block has a third party signature with an algorithm which is not allowed',
        ];
    }

    #[Test]
    #[DataProvider('blockLimits')]
    public function authorityBlockOverALimitThrowsDeserializationLimitException(string $limit, string $message): void
    {
        $root = PrivateKey::generate();
        $token = self::token($root);
        $limits = new DeserializationLimits(authority: new BlockLimits(...[$limit => 0]));

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage("block 0 exceeds the deserialization limits: {$message}");

        Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits);
    }

    public static function blockLimits(): iterable
    {
        yield 'maxBlockSize' => ['maxBlockSize', 'a Datalog block is too large'];
        yield 'maxFacts' => ['maxFacts', 'a block contains too many facts'];
        yield 'maxRules' => ['maxRules', 'a block contains too many rules'];
        yield 'maxChecks' => ['maxChecks', 'a block contains too many checks'];
        yield 'maxSymbolsPerBlock' => ['maxSymbolsPerBlock', 'a block contains too many symbols'];
        yield 'maxPublicKeysPerBlock' => ['maxPublicKeysPerBlock', 'a block contains too many public keys'];
        yield 'maxQueriesPerCheck' => ['maxQueriesPerCheck', 'a check contains too many queries'];
        yield 'maxPredicatesPerBody' => [
            'maxPredicatesPerBody',
            'a rule or query body contains too many predicates',
        ];
        yield 'maxExpressionsPerBody' => [
            'maxExpressionsPerBody',
            'a rule or query body contains too many expressions',
        ];
        yield 'maxOpsPerExpression' => ['maxOpsPerExpression', 'an expression contains too many operations'];
        yield 'maxTermsPerPredicate' => ['maxTermsPerPredicate', 'a fact or predicate contains too many terms'];
        yield 'maxNameLength' => ['maxNameLength', 'a name is too long'];
        yield 'maxBytesLength' => ['maxBytesLength', 'a bytes value is too long'];
        yield 'maxStringLength' => ['maxStringLength', 'a string is too long'];
        yield 'maxSetLength' => ['maxSetLength', 'a set is too long'];
        yield 'maxArrayLength' => ['maxArrayLength', 'an array is too long'];
        yield 'maxMapLength' => ['maxMapLength', 'a map is too long'];
    }

    #[Test]
    #[DataProvider('forbiddenFeatures')]
    public function authorityBlockUsingAForbiddenFeatureThrowsDeserializationLimitException(
        array $limits,
        string $message,
    ): void {
        $root = PrivateKey::generate();
        $token = self::token($root);
        $limits = new DeserializationLimits(authority: new BlockLimits(...$limits));

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage("block 0 exceeds the deserialization limits: {$message}");

        Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits);
    }

    public static function forbiddenFeatures(): iterable
    {
        yield 'check kinds' => [
            ['allowedCheckKinds' => [CheckKind::All, CheckKind::Reject]],
            'a check kind is not allowed',
        ];
        yield 'term types' => [['allowedTermTypes' => [TermType::IntegerTerm]], 'a term type is not allowed'];
        yield 'map key types' => [
            ['allowedMapKeyTypes' => [MapKeyType::IntegerKey]],
            'a map key type is not allowed',
        ];
        yield 'unary operations' => [
            ['allowedUnaryOps' => [UnaryOpKind::Negate]],
            'a unary operation is not allowed',
        ];
        yield 'binary operations' => [
            ['allowedBinaryOps' => [BinaryOpKind::LessThan]],
            'a binary operation is not allowed',
        ];
        yield 'trusting scopes' => [
            [
                'allowedTrustingScopes' => [
                    ScopeKind::Authority,
                    ScopeKind::Previous,
                    ScopeKind::Secp256r1PublicKey,
                    ScopeKind::Secp384r1PublicKey,
                ],
            ],
            'a trusted scope is not allowed',
        ];
    }

    #[Test]
    public function tokenUsingOnlyAllowedFeaturesIsDeserialized(): void
    {
        $root = PrivateKey::generate();
        $token = self::token($root);
        $limits = new DeserializationLimits(authority: new BlockLimits(
            allowedCheckKinds: [CheckKind::One],
            allowedTermTypes: [
                TermType::StringTerm,
                TermType::BytesTerm,
                TermType::IntegerTerm,
                TermType::ArrayTerm,
                TermType::SetTerm,
                TermType::MapTerm,
            ],
            allowedMapKeyTypes: [MapKeyType::StringKey],
            allowedUnaryOps: [UnaryOpKind::Length],
            allowedBinaryOps: [BinaryOpKind::GreaterThan],
            allowedTrustingScopes: [ScopeKind::Ed25519PublicKey],
        ));

        static::assertSame(3, Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits)->blockCount());
    }

    #[Test]
    #[DataProvider('externalFunctionLimits')]
    public function forbiddenExternalFunctionThrowsDeserializationLimitException(string $limit): void
    {
        $root = PrivateKey::generate();
        $token = self::tokenWithExternalFunctions($root);
        $limits = new DeserializationLimits(authority: new BlockLimits(...[$limit => ['other']]));

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage('an external function is not allowed');

        Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits);
    }

    public static function externalFunctionLimits(): iterable
    {
        yield 'unary' => ['allowedUnaryExternalFunctions'];
        yield 'binary' => ['allowedBinaryExternalFunctions'];
    }

    #[Test]
    public function allowedExternalFunctionsAreDeserialized(): void
    {
        $root = PrivateKey::generate();
        $token = self::tokenWithExternalFunctions($root);
        $limits = new DeserializationLimits(authority: new BlockLimits(allowedUnaryExternalFunctions: [
            'first',
        ], allowedBinaryExternalFunctions: ['second']));

        static::assertSame(1, Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits)->blockCount());
    }

    #[Test]
    public function allowNothingRejectsEveryToken(): void
    {
        $root = PrivateKey::generate();
        $token = (new BiscuitBuilder('user("alice");'))->build($root);

        $this->expectException(DeserializationLimitException::class);

        Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), DeserializationLimits::allowNothing());
    }

    #[Test]
    public function allowNothingAcceptsATokenWhenEveryFeatureItUsesIsEnabled(): void
    {
        $root = PrivateKey::generate();
        $token = (new BiscuitBuilder('user("alice");'))->build($root);
        $limits = self::minimalLimits(['allowedTermTypes' => [TermType::StringTerm]]);

        static::assertSame(1, Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits)->blockCount());
    }

    #[Test]
    public function allowNothingForbidsTheFeaturesThatAreNotEnabled(): void
    {
        $root = PrivateKey::generate();
        $token = (new BiscuitBuilder('user("alice");'))->build($root);

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage('block 0 exceeds the deserialization limits: a term type is not allowed');

        Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), self::minimalLimits([]));
    }

    #[Test]
    public function attenuationsCanAllowNothing(): void
    {
        $root = PrivateKey::generate();
        $token = self::token($root);
        $limits = new DeserializationLimits(attenuations: BlockLimits::allowNothing());

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage('block 1 exceeds the deserialization limits');

        Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits);
    }

    #[Test]
    public function attenuationLimitsDoNotApplyToTheAuthorityBlock(): void
    {
        $root = PrivateKey::generate();
        $token = self::token($root);
        $limits = new DeserializationLimits(attenuations: new BlockLimits(maxChecks: 0));

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage('block 1 exceeds the deserialization limits: a block contains too many checks');

        Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits);
    }

    #[Test]
    public function closuresCanBeForbidden(): void
    {
        $root = PrivateKey::generate();
        $token = self::token($root);
        $limits = new DeserializationLimits(attenuations: new BlockLimits(allowClosures: false));

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage('block 1 exceeds the deserialization limits: closures are not allowed');

        Biscuit::fromBase64($token->toBase64(), $root->getPublicKey(), $limits);
    }

    #[Test]
    public function rawTokenOverALimitThrowsDeserializationLimitException(): void
    {
        $root = PrivateKey::generate();
        $token = self::token($root);

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage('the token contains too many blocks');

        Biscuit::fromBytes(self::bytes($token), $root->getPublicKey(), new DeserializationLimits(maxBlocks: 2));
    }

    #[Test]
    public function unverifiedTokenOverALimitThrowsDeserializationLimitException(): void
    {
        $token = self::token(PrivateKey::generate());

        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage('the token contains too many blocks');

        UnverifiedBiscuit::fromBase64($token->toBase64(), new DeserializationLimits(maxBlocks: 2));
    }

    #[Test]
    public function negativeTokenLimitThrowsValueError(): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('maxBlocks must be non-negative');

        new DeserializationLimits(maxBlocks: -1);
    }

    #[Test]
    public function negativeBlockLimitThrowsValueError(): void
    {
        $this->expectException(ValueError::class);
        $this->expectExceptionMessage('maxFacts must be non-negative');

        new BlockLimits(maxFacts: -1);
    }

    private static function minimalLimits(array $authority): DeserializationLimits
    {
        return DeserializationLimits::allowNothing(
            maxTokenSize: 1024,
            maxBlocks: 1,
            minSignatureVersion: 0,
            allowUnsealedTokens: true,
            allowedInternalSigningAlgorithms: [Algorithm::Ed25519],
            authority: BlockLimits::allowNothing(...[
                'maxBlockSize' => 1024,
                'maxFacts' => 1,
                'maxSymbolsPerBlock' => 1,
                'maxTermsPerPredicate' => 1,
                'maxNameLength' => 4,
                'maxStringLength' => 5,
                ...$authority,
            ]),
        );
    }

    private static function tokenWithExternalFunctions(PrivateKey $root): Biscuit
    {
        return (new BiscuitBuilder('check if "a".extern::first(), "a".extern::second("b");'))->build($root);
    }

    private static function bytes(Biscuit $token): string
    {
        return pack('C*', ...$token->toBytes());
    }

    private static function token(PrivateKey $root): Biscuit
    {
        $thirdParty = PrivateKey::generate();
        $token = (new BiscuitBuilder(self::AUTHORITY, [], ['issuer' => $root->getPublicKey()]))
            ->build($root)
            ->append(new BlockBuilder('check if [1, 2].any($n -> $n > 1);'));

        return $token->appendThirdParty($thirdParty->getPublicKey(), $token->thirdPartyRequest()->createBlock(
            $thirdParty,
            new BlockBuilder('external(true);'),
        ));
    }
}
