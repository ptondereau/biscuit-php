# Changelog

All notable changes to the packages of this repository are documented in this file. Every package shares the same version.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.8.5] - 2026-12-30

### Extension

#### Added

- `ThirdPartyRequest` and `ThirdPartyBlock` have `toBase64()`, `toBytes()`, `fromBase64()` and `fromBytes()`, so the third party can sign its block in another process.
- `UnverifiedBiscuit::thirdPartyRequest()` and `UnverifiedBiscuit::appendThirdParty()`. The block must be signed for this token, but the key that signed it is not checked: read it with `blockExternalKey()`.
- `seal()` and `externalPublicKeys()` on `Biscuit` and `UnverifiedBiscuit`.
- `Biscuit::rootKeyId()`.
- `fromBytes()`, `toBytes()`, `toBase64()` and `blockExternalKey()` on `UnverifiedBiscuit`.
- `getAlgorithm()`, `toPem()` and `toDer()` on `PublicKey` and `PrivateKey`.
- `Authorizer::queryAll()`, `Authorizer::queryExactlyOne()` and `Authorizer::elapsedSteps()`.
- `AuthorizerLimits` replaces the run limits of the builder for one call. Pass it as `$limits` to `authorize()`, `query()`, `queryAll()` or `queryExactlyOne()` on `Authorizer`.

#### Changed

- Built on biscuit-auth 7.1.0.
- Release builds use fat LTO and one codegen unit. The binary is 24% smaller and authorization is about 20% faster.
- `ThirdPartyRequest::createBlock()` no longer consumes the request.
- Token parameters are marked `#[\SensitiveParameter]`: `$data` of `fromBase64()` and `fromBytes()` on `Biscuit` and `UnverifiedBiscuit`.
- Appending a block to a sealed token fails with `tried to append a block to a sealed token`. The message was `tried to seal an already sealed token`.

#### Fixed

- The `$token` parameter of `AuthorizerBuilder::build()` is marked `#[\SensitiveParameter]`, as the stub already said.

### Stubs

#### Added

- The classes, methods and parameters added to the extension.

#### Changed

- `$data` of `fromBase64()` and `fromBytes()` on `Biscuit` and `UnverifiedBiscuit` is marked `#[\SensitiveParameter]`.

### Symfony bundle

#### Added

- `biscuit.security.load_user_from_provider` loads the user from the firewall user provider by the `user` fact, so the authenticated user is your own entity with its own roles instead of a `BiscuitUser`.
- `biscuit.security.validate_checks` runs the token checks with the `time()` fact during authentication, so an expired token gets a 401 instead of passing role checks. Every check in your tokens must pass with `time()` alone.
- `BiscuitAuthenticator` and `TestBiscuitAuthenticator` return a `BiscuitPostAuthenticationToken`, whose `getBiscuit()` holds the verified token. `BiscuitVoter` reads it from there, so policies work with your own user class.
- Autowiring aliases for `AuthenticationFailureResponseFactory` and `AuthorizerBuilderFactory`.
- `biscuit.user_provider` lets a stateful firewall use `BiscuitUser`. Declare it under `security.providers`: the session drops the `BiscuitUser`, so every request must carry its token. `BiscuitUser` used to fail the first response, because the Biscuit cannot be serialized into the session.
- `biscuit.run_limits` sets the Datalog run limits of the voter, of `biscuit.security.validate_checks` and of `biscuit:policy:test`.

#### Fixed

- `BiscuitVoter` logs a warning when a run limit stops a policy check. It denied access without a trace.
- `TestBiscuitAuthenticator` works in a firewall. Its `createToken()` threw a `LogicException`, but Symfony calls it on every successful authentication, so no request could authenticate with it.

### Tooling

#### Changed

- Mago 1.74.0.

## [0.8.4] - 2026-12-11

### Extension

#### Added

- ECDSA P-384 keys and signatures, with `Algorithm::Secp384r1` and `ScopeKind::Secp384r1PublicKey`. Like secp256r1, `revocationIds()` lists the alternate form of each secp384r1 signature after the block identifiers.

#### Changed

- Built on biscuit-auth 7.0.0.

### Stubs

#### Added

- `Algorithm::Secp384r1` and `ScopeKind::Secp384r1PublicKey`.

### Symfony bundle

#### Added

- `biscuit:keys:generate --algorithm=secp384r1`.

#### Changed

- Requires the extension 0.8.4 or later, for `--algorithm=secp384r1`.
- The profiler uses `@biscuit-auth/web-components` 0.8.0, built on biscuit-auth 7.0.0. It shows tokens with secp384r1 signatures.

#### Fixed

- The profiler loads the tree-sitter wasm files from the bundle's public directory. It requested them from `/assets/` at the site root, where they are not installed.

### Tooling

#### Changed

- CI checks the Symfony bundle and the Laravel package against the stubs of the same commit, not the released ones.

## [0.8.3] - 2026-12-07

### Extension

#### Changed

- Private key parameters are marked `#[\SensitiveParameter]`. From PHP 8.2, exception traces show a `SensitiveParameterValue` instead of the key. This covers the `PrivateKey` constructor, `PrivateKey::fromBytes()`, `PrivateKey::fromPem()`, `PrivateKey::fromDer()`, `KeyPair::fromPrivateKey()`, `BiscuitBuilder::build()` and `ThirdPartyRequest::createBlock()`.

- Built on ext-php-rs 0.17.2.

#### Deprecated

- `KeyPair`. `new KeyPair()` and `KeyPair::fromPrivateKey()` trigger an `E_DEPRECATED` notice. Use `PrivateKey::generate()` and `PrivateKey::getPublicKey()` instead. biscuit-auth 7 has no `KeyPair` type anymore.

#### Fixed

- Exceptions thrown by the extension carry the file, line and stack trace of the PHP call. `getFile()` returned an empty string.

### Stubs

#### Changed

- The same parameters carry `#[SensitiveParameter]`.

#### Deprecated

- `KeyPair`.

### Symfony bundle

#### Deprecated

- `BiscuitTestTrait::getTestKeyPair()`. Use `getTestPrivateKey()` and `getTestPublicKey()` instead. It returns a new `KeyPair` object on each call, for the same keys.

#### Changed

- `biscuit:keys:generate` and `BiscuitTestTrait` use `PrivateKey` instead of `KeyPair`.
- `RevocationEntryFactory::allFromToken()` and `biscuit:revocation:revoke --all-ids` revoke one identifier per block. For a token with secp256r1 signatures, they also revoked the alternate signature identifiers, which the revocation check already rejects.
- `biscuit:token:inspect`, `biscuit:token:attenuate` and the profiler panel label the alternate signature identifiers.

## [0.8.2] - 2026-12-06

### Extension

#### Added

- `DeserializationLimits` and `BlockLimits` restrict the tokens that `Biscuit::fromBase64()`, `Biscuit::fromBytes()` and `UnverifiedBiscuit::fromBase64()` accept, through a new `limits` parameter. A token over a limit throws a `DeserializationLimitException`, a subclass of `FormatException`.
- `BlockLimits` takes allow-lists of Datalog features, with the `CheckKind`, `TermType`, `MapKeyType`, `UnaryOpKind`, `BinaryOpKind` and `ScopeKind` enums.
- `DeserializationLimits::allowNothing()` and `BlockLimits::allowNothing()` create limits that allow only what their arguments enable.
- PHP 8.6 support, with pre-built binaries.

#### Changed

- Built on biscuit-auth 7.0.0-rc.1 and ext-php-rs 0.17.1.
- Merging a builder into itself throws an `Error`. It used to throw a `BuilderStateException`.
- A method called on an object whose class skips `parent::__construct()` throws an `Error`. It used to throw a plain `Exception`.
- `ReflectionClass::isCloneable()` returns `false` for `KeyPair` and `ThirdPartyRequest`. Cloning them already threw an `Error`.
- `FormatException` messages give the cause of the failure.
- `revocationIds()` on a token with secp256r1 signatures also lists the alternate form of each of these signatures, after the block identifiers.
- A token with a block that references an unknown symbol is rejected when parsed.
- `Biscuit::__toString()` prints third-party blocks with their own symbols.

#### Fixed

- `reject if` checks with several queries.
- `phpinfo()` reports the biscuit-auth version in use.

### Stubs

#### Added

- `DeserializationLimits`, `BlockLimits` and `DeserializationLimitException`.
- `CheckKind`, `TermType`, `MapKeyType`, `UnaryOpKind`, `BinaryOpKind` and `ScopeKind` enums.
- `limits` parameter on `Biscuit::fromBase64()`, `Biscuit::fromBytes()` and `UnverifiedBiscuit::fromBase64()`.

#### Fixed

- `RunLimitException` documents code `4`.
- `revocationIds()` documents the alternate signature identifiers.

### Symfony bundle

#### Fixed

- `RevocationEntryFactory::fromToken()` and `biscuit:revocation:revoke` revoke the last block of a token with secp256r1 signatures. With an extension built on biscuit-auth 7.0.0-rc.1, they revoked the alternate signature of an earlier block, which also revoked the parent token.

#### Changed

- `biscuit:revocation:revoke` labels the alternate signature identifiers in the revocation chain.
- Tested with Symfony 8.2 and PHP 8.6.

### Laravel package

#### Changed

- Tested with PHP 8.6 on Laravel 13.

### Tooling

#### Changed

- Mago 1.65.1. The `excessive-parameter-list` and `too-many-enum-cases` rules skip the stubs.
- CI lints the Rust examples. The fixtures example works with biscuit-auth 7.0.0-rc.1 again.
- CI and the release workflow cover PHP 8.6. The musl builds for PHP 8.6 NTS use the `nts` Docker image, because the `cli` image is thread-safe from PHP 8.6.
- `php-cs-fixer` runs on PHP versions it does not support yet, such as PHP 8.6.

## [0.8.1] - 2026-11-11

### Symfony bundle

#### Changed

- Requires the extension 0.8 or later.

### Laravel package

#### Changed

- Requires the extension 0.8 or later.

## [0.8.0] - 2026-11-11

### Extension

#### Added

- `AuthorizerBuilder::setLimits()` takes a `maxSteps` limit. `RunLimitException` has code `4` when it is reached.

#### Changed

- Built on biscuit-auth 7.0.0-alpha.1 and ext-php-rs 0.16.4. Datalog evaluation now stops after 1000 steps by default.

### Stubs

#### Added

- `maxSteps` parameter on `AuthorizerBuilder::setLimits()`.

### Symfony bundle

#### Changed

- The `lit-analyzer` dependency of `@biscuit-auth/web-components` is overridden to 2.x in `assets`, dropping vulnerable `micromatch`, `braces` and `decode-uri-component` versions. The built assets do not change.

### Tooling

#### Changed

- Mago 1.59.0.
- PHPUnit 10.5.62 or later, 11.5.50 or later for the Symfony bundle, to avoid CVE-2026-24765.

## [0.7.0] - 2026-10-16

### Extension

#### Added

- `Fact::terms()` returns the terms of a fact as PHP values, so `Authorizer::query()` results can be read without parsing `__toString()`.
- Datalog parameters accept a `DateTimeInterface` for dates.
- `Bytes` wraps a binary string so it binds as a Datalog bytes term. `Fact::terms()` returns bytes as `Bytes`.

#### Changed

- **BREAKING**: a list parameter always binds as a set. A list of ints between 0 and 255, or an empty list, used to bind as bytes, so such a set could not be passed. Wrap bytes in `Bytes` instead.

#### Fixed

- `AuthorizationException` and `RunLimitException` messages no longer repeat their cause.
- An argument of the wrong type throws a `TypeError`, with ext-php-rs 0.16.3. A required argument used to throw a plain `Exception`, and an optional one was read as `null`.
- `AuthorizerBuilder::setLimits()` applies a `maxTime` given as an int. It used to be ignored, so the default limit stayed.

### Stubs

#### Added

- `Fact::terms()`, and `DateTimeInterface` in the parameter types.
- `Bytes`, also accepted in the parameter types.

### Symfony bundle

#### Changed

- Requires the extension 0.7 or later, for date parameters.

#### Fixed

- Template parameters bind as Datalog dates from a `DateTimeInterface`, or from a `--param` value in RFC 3339 form such as `2026-08-06T12:00:00Z`.
- The README's `expires` block template checks `time($t)`, the fact the voter adds, instead of `now($t)`.

### Laravel package

#### Added

- New `ptondereau/biscuit-laravel` package for Laravel 12 and 13 on PHP 8.2 or later.
- Datalog policies from `config/biscuit.php` work as Gate abilities, with placeholders filled from the Gate argument. The token comes from the bearer header or a cookie, next to the app's own authentication.
- `PublicKey` and `PrivateKey` container bindings, loaded from a hex string or a PEM file.

### Tooling

#### Changed

- Mago 1.57.0.

## [0.6.0] - 2026-10-10

### Symfony bundle

#### Changed

- The bundle is now developed in [ptondereau/biscuit-php](https://github.com/ptondereau/biscuit-php) under `packages/symfony-bundle` and follows the extension version. [ptondereau/biscuit-sf-bundle](https://github.com/ptondereau/biscuit-sf-bundle) is a read-only mirror. Earlier releases are in the [bundle changelog](packages/symfony-bundle/CHANGELOG.md).

### Stubs

#### Changed

- The stubs are maintained under `packages/stubs`. The published package layout is unchanged.

## Earlier releases

Extension releases up to 0.5.6 are described in the [GitHub releases](https://github.com/ptondereau/biscuit-php/releases).

[Unreleased]: https://github.com/ptondereau/biscuit-php/compare/v0.8.5...HEAD
[0.8.5]: https://github.com/ptondereau/biscuit-php/compare/v0.8.4...v0.8.5
[0.8.4]: https://github.com/ptondereau/biscuit-php/compare/v0.8.3...v0.8.4
[0.8.3]: https://github.com/ptondereau/biscuit-php/compare/v0.8.2...v0.8.3
[0.8.2]: https://github.com/ptondereau/biscuit-php/compare/v0.8.1...v0.8.2
[0.8.1]: https://github.com/ptondereau/biscuit-php/compare/v0.8.0...v0.8.1
[0.8.0]: https://github.com/ptondereau/biscuit-php/compare/v0.7.0...v0.8.0
[0.7.0]: https://github.com/ptondereau/biscuit-php/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/ptondereau/biscuit-php/compare/v0.5.6...v0.6.0
