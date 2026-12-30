<?php

declare(strict_types=1);

namespace Biscuit\Tests;

use Biscuit\Auth\AuthorizerBuilder;
use Biscuit\Auth\Biscuit;
use Biscuit\Auth\BlockBuilder;
use Biscuit\Auth\DeserializationLimits;
use Biscuit\Auth\FailedCheck;
use Biscuit\Auth\PrivateKey;
use Biscuit\Auth\PublicKey;
use Biscuit\Auth\ThirdPartyRequest;
use Biscuit\Exception\AuthorizationException;
use Biscuit\Exception\AuthorizerBuildException;
use Biscuit\Exception\BiscuitException;
use Biscuit\Exception\BlockAppendException;
use Biscuit\Exception\DeserializationLimitException;
use Biscuit\Exception\FormatException;
use Biscuit\Exception\ThirdPartyBlockAppendException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SamplesTest extends TestCase
{
    private const UNSUPPORTED = [
        'test035_ffi.bc' => 'extern functions are not exposed to PHP',
    ];

    public static function validations(): iterable
    {
        foreach (self::samples()['testcases'] as $case) {
            foreach ($case['validations'] as $name => $validation) {
                yield trim("{$case['filename']} {$name}") => [$case['filename'], $validation];
            }
        }
    }

    public static function parsableTokens(): iterable
    {
        foreach (self::samples()['testcases'] as $case) {
            $validation = reset($case['validations']);
            if (($validation['result']['value']['type'] ?? null) !== 'format') {
                yield $case['filename'] => [$case, $validation['revocation_ids']];
            }
        }
    }

    #[Test]
    #[DataProvider('validations')]
    public function authorizationMatchesSpecification(string $filename, array $validation): void
    {
        $unsupported = self::UNSUPPORTED[$filename] ?? null;
        if ($unsupported !== null) {
            static::markTestSkipped($unsupported);
        }

        static::assertSame(
            self::expectedOutcome($validation['result']),
            self::outcome($filename, $validation['authorizer_code']),
        );
    }

    #[Test]
    #[DataProvider('parsableTokens')]
    public function tokenContentMatchesSpecification(array $case, array $revocationIds): void
    {
        $token = self::token($case['filename']);
        $indexes = range(0, $token->blockCount() - 1);

        static::assertSame(array_column($case['token'], 'code'), array_map($token->blockSource(...), $indexes));
        static::assertSame(
            array_column($case['token'], 'external_key'),
            array_map(static fn(int $index): ?string => $token->blockExternalKey($index)?->toHex(), $indexes),
        );
        static::assertSame($revocationIds, $token->revocationIds());
    }

    #[Test]
    public function sealedTokenIsRejectedWhenSealedTokensAreNotAllowed(): void
    {
        $this->expectException(DeserializationLimitException::class);
        $this->expectExceptionMessage('sealed tokens are not allowed');

        Biscuit::fromBytes(
            file_get_contents(self::samplesDir() . 'test020_sealed.bc'),
            PublicKey::fromBytes(hex2bin(self::samples()['root_public_key'])),
            new DeserializationLimits(allowSealedTokens: false),
        );
    }

    #[Test]
    public function sealedTokenRejectsBlock(): void
    {
        $sealed = self::token('test020_sealed.bc');

        $this->expectException(BlockAppendException::class);
        $this->expectExceptionMessage('tried to append a block to a sealed token');

        $sealed->append(new BlockBuilder('group("admin")'));
    }

    #[Test]
    public function sealedTokenRejectsThirdPartyBlock(): void
    {
        $sealed = self::token('test020_sealed.bc');
        $thirdParty = PrivateKey::generate();
        $lastSignature = hex2bin($sealed->revocationIds()[$sealed->blockCount() - 1]);
        $previousSignatureField = "\x1a" . chr(strlen($lastSignature));
        $block = ThirdPartyRequest::fromBytes($previousSignatureField . $lastSignature)->createBlock(
            $thirdParty,
            new BlockBuilder('group("admin")'),
        );

        $this->expectException(ThirdPartyBlockAppendException::class);
        $this->expectExceptionMessage('tried to append a block to a sealed token');

        $sealed->appendThirdParty($thirdParty->getPublicKey(), $block);
    }

    private static function expectedOutcome(array $result): array
    {
        $error = $result['value'];
        $logic = $error['value'] ?? [];

        return match (true) {
            $result['type'] === 'ok' => ['Ok' => $result['value']],
            $error['type'] === 'execution' => ['Error' => AuthorizationException::class],
            $error['type'] === 'format' => ['Error' => FormatException::class],
            $logic['type'] === 'unauthorized' => ['Unauthorized' => $logic['value']],
            $logic['type'] === 'invalid_block_rule' => ['Error' => AuthorizerBuildException::class],
        };
    }

    private static function outcome(string $filename, string $authorizerCode): array
    {
        try {
            $token = self::token($filename);
        } catch (FormatException) {
            return ['Error' => FormatException::class];
        }

        try {
            return [
                'Ok' => (new AuthorizerBuilder($authorizerCode))
                    ->build($token)
                    ->authorize()
                    ->getPolicyId(),
            ];
        } catch (AuthorizationException $e) {
            $policy = $e->getMatchedPolicy();
            if ($policy === null) {
                return ['Error' => AuthorizationException::class];
            }

            return [
                'Unauthorized' => [
                    'policy' => ['type' => $policy->getKind(), 'value' => $policy->getPolicyId()],
                    'checks' => array_map(self::failedCheck(...), $e->getFailedChecks()),
                ],
            ];
        } catch (BiscuitException $e) {
            return ['Error' => $e::class];
        }
    }

    private static function failedCheck(FailedCheck $check): array
    {
        $origin = $check->getOrigin();

        return [
            'type' => $origin,
            'value' => match ($origin) {
                'block' => [
                    'block_id' => $check->getBlockId(),
                    'check_id' => $check->getCheckId(),
                    'rule' => $check->getRule(),
                ],
                'authorizer' => [
                    'check_id' => $check->getCheckId(),
                    'rule' => $check->getRule(),
                ],
            },
        ];
    }

    private static function token(string $filename): Biscuit
    {
        return Biscuit::fromBytes(
            file_get_contents(self::samplesDir() . $filename),
            PublicKey::fromBytes(hex2bin(self::samples()['root_public_key'])),
        );
    }

    private static function samples(): array
    {
        static $samples;

        return $samples ??= json_decode(
            file_get_contents(self::samplesDir() . 'samples.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    private static function samplesDir(): string
    {
        static $dir;

        return $dir ??= dirname(self::cargoManifests()['biscuit-auth']) . '/samples/';
    }

    private static function cargoManifests(): array
    {
        $manifest = escapeshellarg(dirname(__DIR__) . '/Cargo.toml');
        $metadata = json_decode(
            (string) shell_exec("cargo metadata --format-version 1 --manifest-path {$manifest}"),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        return array_column($metadata['packages'], 'manifest_path', 'name');
    }
}
