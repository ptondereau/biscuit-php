# PHP Extension for Biscuit

PHP bindings for [Biscuit](https://www.biscuitsec.org), a bearer token supporting offline attenuation, decentralized verification, and powerful authorization policies.

[![CI](https://github.com/ptondereau/biscuit-php/actions/workflows/tests.yml/badge.svg)](https://github.com/ptondereau/biscuit-php/actions/workflows/tests.yml)
[![Split](https://github.com/ptondereau/biscuit-php/actions/workflows/split.yml/badge.svg)](https://github.com/ptondereau/biscuit-php/actions/workflows/split.yml)
[![Coverage Status](https://coveralls.io/repos/github/ptondereau/biscuit-php/badge.svg?branch=main)](https://coveralls.io/github/ptondereau/biscuit-php?branch=main)
[![PHP Version](https://img.shields.io/packagist/php-v/ptondereau/biscuit-php.svg)](https://packagist.org/packages/ptondereau/biscuit-php)
[![License](https://img.shields.io/badge/license-Apache%202.0-blue.svg)](LICENSE)

## Packages

This repository holds the extension and the PHP packages built on top of it. They share one version and one [changelog](./CHANGELOG.md).

| Package | Source | Packagist | Version |
| --- | --- | --- | --- |
| Extension | repository root | [`ptondereau/biscuit-php`](https://packagist.org/packages/ptondereau/biscuit-php) | [![Latest Version](https://img.shields.io/packagist/v/ptondereau/biscuit-php.svg)](https://packagist.org/packages/ptondereau/biscuit-php) |
| IDE and static-analysis stubs | [`packages/stubs`](./packages/stubs) | [`ptondereau/biscuit-php-stubs`](https://packagist.org/packages/ptondereau/biscuit-php-stubs) | [![Latest Version](https://img.shields.io/packagist/v/ptondereau/biscuit-php-stubs.svg)](https://packagist.org/packages/ptondereau/biscuit-php-stubs) |
| Symfony bundle | [`packages/symfony-bundle`](./packages/symfony-bundle) | [`ptondereau/biscuit-symfony-bundle`](https://packagist.org/packages/ptondereau/biscuit-symfony-bundle) | [![Latest Version](https://img.shields.io/packagist/v/ptondereau/biscuit-symfony-bundle.svg)](https://packagist.org/packages/ptondereau/biscuit-symfony-bundle) |
| Laravel package | [`packages/laravel`](./packages/laravel) | [`ptondereau/biscuit-laravel`](https://packagist.org/packages/ptondereau/biscuit-laravel) | [![Latest Version](https://img.shields.io/packagist/v/ptondereau/biscuit-laravel.svg)](https://packagist.org/packages/ptondereau/biscuit-laravel) |

On every push to `main` and on release tags, the [`split`](./.github/workflows/split.yml) workflow mirrors each directory of `packages/` to its read-only repository ([`biscuit-php-stubs`](https://github.com/ptondereau/biscuit-php-stubs), [`biscuit-sf-bundle`](https://github.com/ptondereau/biscuit-sf-bundle), [`biscuit-laravel`](https://github.com/ptondereau/biscuit-laravel)), which is what Packagist tracks. Issues and pull requests for every package go to this repository.

## Documentation and Specifications

- [Biscuit Website](https://www.biscuitsec.org) - Documentation and examples
- [Biscuit Specification](https://github.com/biscuit-auth/biscuit)
- [Biscuit Rust](https://github.com/biscuit-auth/biscuit-rust) - Technical details
- [Upgrading Guide](./UPGRADING.md) - Migration guide for breaking changes

## Requirements

- [`cargo-php`](https://crates.io/crates/cargo-php)
- PHP >= 8.1 with `php-dev` installed
- Rust
- Clang

## Installation

### Pre-built Binaries (Recommended)

Pre-built binaries are available for Linux (glibc/musl, x86_64/arm64), macOS (x86_64/arm64), and Windows (x86_64) across PHP 8.1 through 8.6, with both Thread-Safe (TS) and Non-Thread-Safe (NTS) variants. Download the appropriate archive for your platform from the [latest release](https://github.com/ptondereau/biscuit-php/releases/latest).

#### Quick Installation (Linux glibc x86_64, PHP 8.3 NTS shown)

```bash
# Pick the archive matching your PHP version, libc, arch, and TS/NTS:
VERSION=v0.8.5
wget https://github.com/ptondereau/biscuit-php/releases/download/${VERSION}/php_biscuit_php-${VERSION}_php8.3-x86_64-linux-glibc-nts.zip
unzip php_biscuit_php-${VERSION}_php8.3-x86_64-linux-glibc-nts.zip

# Move to PHP extension directory (adjust path for your system)
sudo mv biscuit_php.so /usr/lib/php/$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')/

# Enable the extension
echo "extension=biscuit_php.so" | sudo tee /etc/php/$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')/mods-available/biscuit_php.ini
sudo phpenmod biscuit_php

# Verify installation
php -m | grep biscuit_php
```

### PIE installation

We support [PIE](https://github.com/php/pie/) installation:
```bash
pie install ptondereau/biscuit-php
```

and you can add in your `composer.json`:
```json
{
    // ...
    "ext-biscuit_php": "*",
    // ...
}
```


### Build from Source

If pre-built binaries are not available for your platform:

```bash
# Clone the repository
git clone https://github.com/ptondereau/biscuit-php.git
cd biscuit-php

# Install dependencies
composer install

# Build the extension
cargo build --release

# Load the extension
php -dextension=target/release/libbiscuit_php.so -m | grep biscuit_php
```

### IDE stubs and static analysis

PHP stubs for the whole extension API are published as a dedicated Composer package, [`ptondereau/biscuit-php-stubs`](https://github.com/ptondereau/biscuit-php-stubs):

```bash
composer require --dev ptondereau/biscuit-php-stubs
```

The stubs ship with full docblocks (usage examples, precise types, and `@throws` annotations), so IDEs, PHPStan, and Psalm can understand the API without loading the extension. Every stub method throws an `Error` when called, so a missing extension fails loudly at runtime instead of silently.

## Quick Start

```php
<?php

use Biscuit\Auth\{Biscuit, BiscuitBuilder, PrivateKey, AuthorizerBuilder};

// Generate a root key
$root = PrivateKey::generate();

// Create a biscuit token (can pass code directly to constructor)
$builder = new BiscuitBuilder('user("alice"); resource("file1")');
$biscuit = $builder->build($root);

// Serialize to base64
$token = $biscuit->toBase64();

// Parse and authorize
$parsed = Biscuit::fromBase64($token, $root->getPublicKey());

// Authorizer with inline code
$authBuilder = new AuthorizerBuilder('allow if user("alice"), resource("file1")');
$authorizer = $authBuilder->build($parsed);

// Check authorization: returns the matched allow policy,
// or throws Biscuit\Exception\AuthorizationException on failure
$policy = $authorizer->authorize();
echo "Authorized by policy #{$policy->getPolicyId()} ({$policy->getKind()})";
```

## Advanced Examples

### Third-Party Blocks

```php
// Token holder: create the request
$biscuit = $builder->build($rootKey);
$serializedRequest = $biscuit->thirdPartyRequest()->toBase64();

// Third party: sign a block
$thirdPartyKey = PrivateKey::generate();
$externalBlock = new BlockBuilder();
$externalBlock->addCode('external_fact("verified");');
$serializedBlock = ThirdPartyRequest::fromBase64($serializedRequest)
    ->createBlock($thirdPartyKey, $externalBlock)
    ->toBase64();

// Token holder: append the block
$biscuitWithAttestation = $biscuit->appendThirdParty(
    $thirdPartyKey->getPublicKey(),
    ThirdPartyBlock::fromBase64($serializedBlock)
);
```

### Parameterized Primitives

```php
use Biscuit\Auth\{Fact, Rule, Check, Policy, Bytes};

// Fact with constructor params
$fact = new Fact('user({id})', ['id' => 'alice']);

// Rule with params
$rule = new Rule('can_read($u, {res}) <- user($u)', ['res' => 'file1']);

// Check with params
$check = new Check('check if user({name})', ['name' => 'alice']);

// Policy with params
$policy = new Policy('allow if user({name})', ['name' => 'alice']);

// Or use set() method for dynamic values
$fact = new Fact('user({id})');
$fact->set('id', $userId);

// Dates accept any DateTimeInterface
$check = new Check('check if time($t), $t < {expires}', ['expires' => new DateTimeImmutable('+1 hour')]);

// Lists bind as sets
$check = new Check('check if role($r), {roles}.contains($r)', ['roles' => ['admin', 'editor']]);

// Binary strings bind as bytes once wrapped in Bytes
$fact = new Fact('digest({digest})', ['digest' => new Bytes(hash('sha256', $payload, true))]);
```

### Authorizer Queries

```php
$authorizer = $authBuilder->build($biscuit);

$rule = new Rule('users($id) <- user($id)');
$facts = $authorizer->query($rule);

foreach ($facts as $fact) {
    [$id] = $fact->terms();
    echo "Found: {$fact->name()} {$id}\n";
}
```

`Fact::terms()` returns PHP values in the types accepted as parameters: int, bool, string, `Bytes` for bytes, `DateTimeImmutable` in UTC for dates and a list for sets. Null, arrays, maps and unbound parameters throw a `TermException`.

### Datalog Statistics

Read the authorizer's engine statistics without triggering evaluation:

```php
try {
    $policy = $authorizer->authorize();
} finally {
    $statistics = [
        'execution_time_seconds' => $authorizer->executionTime(),
        'iterations' => $authorizer->iterations(),
        'fact_count' => $authorizer->factCount(),
    ];
}
```

`executionTime()` returns the cumulative engine time in seconds as a float, or
`null` when unavailable. It includes inference and subsequent authorization or
query evaluation, but excludes token verification, authorizer construction, and
PHP binding overhead. It is not the duration of the last PHP call.

`iterations()` counts inference passes that generated new facts. `factCount()`
includes initial and derived facts, distinguished by their origin sets. Repeated
calls may reuse completed inference without increasing either counter.

Statistics remain readable after an exception. If inference was interrupted,
the counters can contain partial results while the time is still `null`; a
recorded time does not imply successful authorization. Snapshots preserve these
statistics, so restored values can describe earlier execution.

### Run Limits

The Datalog engine stops after 1000 facts, 100 iterations, 1000 evaluation
steps, or 1 ms of engine time by default. Hitting a limit is not a policy decision: it throws
`Biscuit\Exception\RunLimitException`, a subclass of `AuthorizationException`
whose `getCode()` is `1` (facts), `2` (iterations), `3` (time), or `4` (steps). Raise the
limits on the builder when the defaults are too tight for your host:

```php
$authBuilder->setLimits(maxTime: 0.05);

try {
    $authorizer = $authBuilder->build($token);
    $authorizer->authorize();
} catch (RunLimitException $e) {
    // engine interrupted, not a denial
} catch (AuthorizationException $e) {
    // denied
}
```

Arguments left `null` keep their current value. Limits travel with snapshots.

Pass `AuthorizerLimits` to `authorize()`, `query()`, `queryAll()` or
`queryExactlyOne()` to replace the limits of the builder for one call:

```php
$authorizer->authorize(new AuthorizerLimits(maxTime: 0.05));
```

Arguments left `null` keep the value set on the builder. The limits of the builder
are shared by all the calls on an authorizer, but `AuthorizerLimits` do not count
the time and the steps of the previous calls. For a query, `maxTime` limits the
generation of facts, not the query itself: use `maxSteps` to limit both.

### Deserialization Limits

`Biscuit::fromBase64()`, `Biscuit::fromBytes()` and `UnverifiedBiscuit::fromBase64()`
accept every valid token by default. Pass `DeserializationLimits` to reject a token
while it is deserialized, for example when it is too large or has too many blocks:

```php
$limits = new DeserializationLimits(
    maxTokenSize: 4096,
    maxBlocks: 4,
    allowedInternalSigningAlgorithms: [Algorithm::Ed25519],
    attenuations: new BlockLimits(maxFacts: 0, maxRules: 0, allowClosures: false),
);

try {
    $token = Biscuit::fromBase64($serialized, $rootPublicKey, $limits);
} catch (DeserializationLimitException $e) {
    // the token goes over a limit
} catch (FormatException $e) {
    // the token is not valid
}
```

Arguments left `null` allow everything. `authority` and `attenuations` take the
`BlockLimits` of the authority block and of each attenuation block. `BlockLimits`
also takes allow-lists of Datalog features, such as `allowedCheckKinds` or
`allowedBinaryOps`.

`DeserializationLimits::allowNothing()` and `BlockLimits::allowNothing()` take the
same arguments and start from limits that allow nothing, so you enable only what
your tokens use:

```php
$limits = DeserializationLimits::allowNothing(
    maxTokenSize: 1024,
    maxBlocks: 1,
    minSignatureVersion: 0,
    allowUnsealedTokens: true,
    allowedInternalSigningAlgorithms: [Algorithm::Ed25519],
    authority: BlockLimits::allowNothing(
        maxBlockSize: 512,
        maxFacts: 8,
        maxSymbolsPerBlock: 16,
        maxTermsPerPredicate: 2,
        maxNameLength: 32,
        maxStringLength: 64,
        allowedTermTypes: [TermType::StringTerm],
    ),
);
```

### Root Key Rotation

Set a root key ID on the token. To verify the token, give a key set. The key set uses the root key ID as the index.

```php
$builder = new BiscuitBuilder('user("alice")');
$builder->setRootKeyId(2);
$token = $builder->build($current->getPrivateKey());

$parsed = Biscuit::fromBase64($token->toBase64(), [
    1 => $previous->getPublicKey(),
    2 => $current->getPublicKey(),
]);
```

The extension rejects a token that has no root key ID.
The extension also rejects a token if the key set does not contain its root key ID.
`Biscuit::fromBytes()` and `UnverifiedBiscuit::verify()` also accept a key set.

### Snapshot Persistence

```php
// Save authorizer state
$snapshot = $authorizer->base64Snapshot();

// Restore later
$restored = Authorizer::fromBase64Snapshot($snapshot);
$policy = $restored->authorize();
```

### PEM Key Import

```php
$pem = "-----BEGIN PRIVATE KEY-----\n...\n-----END PRIVATE KEY-----";
$privateKey = PrivateKey::fromPem($pem);
```

### Private Key Generation

```php
use Biscuit\Auth\{PrivateKey, Algorithm};

// Generate a random private key (Ed25519 by default)
$privateKey = PrivateKey::generate();

// Generate with specific algorithm
$privateKey = PrivateKey::generate(Algorithm::Secp256r1);

// Get the corresponding public key
$publicKey = $privateKey->getPublicKey();
```

### Algorithm Support

```php
use Biscuit\Auth\Algorithm;

// Ed25519 is the default algorithm (recommended)
$privateKey1 = PrivateKey::generate(); // Uses Ed25519

// Explicitly use Secp256r1 or Secp384r1
$privateKey2 = PrivateKey::generate(Algorithm::Secp256r1);
$privateKey3 = PrivateKey::generate(Algorithm::Secp384r1);

// Key import defaults to Ed25519
$publicKey = PublicKey::fromBytes($bytes); // Defaults to Ed25519
$publicKey = PublicKey::fromBytes($bytes, Algorithm::Ed25519); // Explicit Ed25519
$publicKey = PublicKey::fromBytes($bytes, Algorithm::Secp256r1); // Explicit Secp256r1
```

## Contributing

Contributions are welcome! See [CONTRIBUTING.md](./CONTRIBUTING.md) for the development setup, the quality gate of each package and the pull request expectations.

## License

Licensed under [Apache License, Version 2.0](./LICENSE).
