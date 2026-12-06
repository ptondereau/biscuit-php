<?php

declare(strict_types=1);

namespace Biscuit\Auth;

use Error;
use ValueError;

/**
 * Restrictions on the content of one block of a token.
 *
 * {@see DeserializationLimits} takes one set of limits for the authority
 * block and one for each attenuation block, so attenuations can be
 * restricted more than the authority block. Arguments left null allow
 * everything with the constructor, and nothing with
 * {@see BlockLimits::allowNothing()}.
 *
 * ```php
 * $limits = new DeserializationLimits(
 *     attenuations: new BlockLimits(maxFacts: 0, maxRules: 0, maxChecks: 10),
 * );
 * ```
 */
class BlockLimits
{
    /**
     * Creates limits that allow everything, except what the arguments restrict.
     *
     * An empty allow-list allows none of its elements.
     *
     * @param int|null $maxBlockSize Maximum size of the serialized Datalog block, in bytes.
     * @param int|null $maxFacts Maximum number of facts.
     * @param int|null $maxRules Maximum number of rules.
     * @param int|null $maxChecks Maximum number of checks.
     * @param int|null $maxSymbolsPerBlock Maximum number of symbols in the symbol table of the block.
     * @param int|null $maxPublicKeysPerBlock Maximum number of public keys in the public key table of the block.
     * @param int|null $maxContextLength Maximum length of the block context, in bytes.
     * @param int|null $maxQueriesPerCheck Maximum number of queries in each check.
     * @param int|null $maxPredicatesPerBody Maximum number of predicates in the body of each rule or check query.
     * @param int|null $maxExpressionsPerBody Maximum number of expressions in the body of each rule or check query.
     * @param int|null $maxOpsPerExpression Maximum number of operations in each expression, nested closures included.
     * @param int|null $maxTermsPerPredicate Maximum number of terms in each fact or predicate.
     * @param int|null $maxNameLength Maximum length of predicate, variable and closure parameter names, in bytes.
     * @param int|null $maxBytesLength Maximum length of bytes terms.
     * @param int|null $maxStringLength Maximum length of string terms, in bytes.
     * @param int|null $maxSetLength Maximum number of elements in each set.
     * @param int|null $maxArrayLength Maximum number of elements in each array.
     * @param int|null $maxMapLength Maximum number of entries in each map.
     * @param bool|null $allowClosures Whether expressions may contain closures.
     * @param list<CheckKind>|null $allowedCheckKinds Kinds of checks allowed.
     * @param list<TermType>|null $allowedTermTypes Types of terms allowed.
     * @param list<MapKeyType>|null $allowedMapKeyTypes Types of map keys allowed.
     * @param list<UnaryOpKind>|null $allowedUnaryOps Unary operations allowed in expressions.
     * @param list<BinaryOpKind>|null $allowedBinaryOps Binary operations allowed in expressions.
     * @param list<ScopeKind>|null $allowedTrustingScopes Scopes that the block, its rules and its checks may trust.
     * @param list<string>|null $allowedUnaryExternalFunctions Names of the external functions that may be called with no argument.
     * @param list<string>|null $allowedBinaryExternalFunctions Names of the external functions that may be called with one argument.
     *
     * @throws ValueError If a value is negative.
     */
    public function __construct(
        ?int $maxBlockSize = null,
        ?int $maxFacts = null,
        ?int $maxRules = null,
        ?int $maxChecks = null,
        ?int $maxSymbolsPerBlock = null,
        ?int $maxPublicKeysPerBlock = null,
        ?int $maxContextLength = null,
        ?int $maxQueriesPerCheck = null,
        ?int $maxPredicatesPerBody = null,
        ?int $maxExpressionsPerBody = null,
        ?int $maxOpsPerExpression = null,
        ?int $maxTermsPerPredicate = null,
        ?int $maxNameLength = null,
        ?int $maxBytesLength = null,
        ?int $maxStringLength = null,
        ?int $maxSetLength = null,
        ?int $maxArrayLength = null,
        ?int $maxMapLength = null,
        ?bool $allowClosures = null,
        ?array $allowedCheckKinds = null,
        ?array $allowedTermTypes = null,
        ?array $allowedMapKeyTypes = null,
        ?array $allowedUnaryOps = null,
        ?array $allowedBinaryOps = null,
        ?array $allowedTrustingScopes = null,
        ?array $allowedUnaryExternalFunctions = null,
        ?array $allowedBinaryExternalFunctions = null,
    ) {
        throw new Error('Biscuit\Auth\BlockLimits::__construct() should be implemented by the biscuit_php extension.');
    }

    /**
     * Creates limits that allow nothing, except what the arguments enable.
     *
     * Arguments left null allow nothing, and an allow-list left null is
     * empty. A future version of the extension may add limits, which these
     * limits will forbid until you enable them.
     *
     * @param int|null $maxBlockSize Maximum size of the serialized Datalog block, in bytes.
     * @param int|null $maxFacts Maximum number of facts.
     * @param int|null $maxRules Maximum number of rules.
     * @param int|null $maxChecks Maximum number of checks.
     * @param int|null $maxSymbolsPerBlock Maximum number of symbols in the symbol table of the block.
     * @param int|null $maxPublicKeysPerBlock Maximum number of public keys in the public key table of the block.
     * @param int|null $maxContextLength Maximum length of the block context, in bytes.
     * @param int|null $maxQueriesPerCheck Maximum number of queries in each check.
     * @param int|null $maxPredicatesPerBody Maximum number of predicates in the body of each rule or check query.
     * @param int|null $maxExpressionsPerBody Maximum number of expressions in the body of each rule or check query.
     * @param int|null $maxOpsPerExpression Maximum number of operations in each expression, nested closures included.
     * @param int|null $maxTermsPerPredicate Maximum number of terms in each fact or predicate.
     * @param int|null $maxNameLength Maximum length of predicate, variable and closure parameter names, in bytes.
     * @param int|null $maxBytesLength Maximum length of bytes terms.
     * @param int|null $maxStringLength Maximum length of string terms, in bytes.
     * @param int|null $maxSetLength Maximum number of elements in each set.
     * @param int|null $maxArrayLength Maximum number of elements in each array.
     * @param int|null $maxMapLength Maximum number of entries in each map.
     * @param bool|null $allowClosures Whether expressions may contain closures.
     * @param list<CheckKind>|null $allowedCheckKinds Kinds of checks allowed.
     * @param list<TermType>|null $allowedTermTypes Types of terms allowed.
     * @param list<MapKeyType>|null $allowedMapKeyTypes Types of map keys allowed.
     * @param list<UnaryOpKind>|null $allowedUnaryOps Unary operations allowed in expressions.
     * @param list<BinaryOpKind>|null $allowedBinaryOps Binary operations allowed in expressions.
     * @param list<ScopeKind>|null $allowedTrustingScopes Scopes that the block, its rules and its checks may trust.
     * @param list<string>|null $allowedUnaryExternalFunctions Names of the external functions that may be called with no argument.
     * @param list<string>|null $allowedBinaryExternalFunctions Names of the external functions that may be called with one argument.
     *
     * @throws ValueError If a value is negative.
     */
    public static function allowNothing(
        ?int $maxBlockSize = null,
        ?int $maxFacts = null,
        ?int $maxRules = null,
        ?int $maxChecks = null,
        ?int $maxSymbolsPerBlock = null,
        ?int $maxPublicKeysPerBlock = null,
        ?int $maxContextLength = null,
        ?int $maxQueriesPerCheck = null,
        ?int $maxPredicatesPerBody = null,
        ?int $maxExpressionsPerBody = null,
        ?int $maxOpsPerExpression = null,
        ?int $maxTermsPerPredicate = null,
        ?int $maxNameLength = null,
        ?int $maxBytesLength = null,
        ?int $maxStringLength = null,
        ?int $maxSetLength = null,
        ?int $maxArrayLength = null,
        ?int $maxMapLength = null,
        ?bool $allowClosures = null,
        ?array $allowedCheckKinds = null,
        ?array $allowedTermTypes = null,
        ?array $allowedMapKeyTypes = null,
        ?array $allowedUnaryOps = null,
        ?array $allowedBinaryOps = null,
        ?array $allowedTrustingScopes = null,
        ?array $allowedUnaryExternalFunctions = null,
        ?array $allowedBinaryExternalFunctions = null,
    ): BlockLimits {
        throw new Error('Biscuit\Auth\BlockLimits::allowNothing() should be implemented by the biscuit_php extension.');
    }
}
