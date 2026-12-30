#![allow(non_snake_case)]

use std::borrow::Cow;
use std::time::Duration;

use biscuit_auth::limits;
use ext_php_rs::prelude::*;

use crate::helpers::{non_negative, value_error};
use crate::keys::Algorithm;

// Rust cases keep the biscuit-auth names. `#[php(name)]` gives the PHP name when
// the biscuit-auth name is a reserved word in PHP.
macro_rules! mirrored_enum {
    (
        $name:ident,
        $php_name:literal,
        $upstream:ty,
        [$($(#[$attr:meta])* $case:ident),+ $(,)?]
    ) => {
        #[php_enum]
        #[php(name = $php_name)]
        pub enum $name {
            $($(#[$attr])* $case),+
        }

        impl From<$name> for $upstream {
            fn from(value: $name) -> Self {
                match value {
                    $($name::$case => Self::$case),+
                }
            }
        }
    };
}

mirrored_enum!(
    CheckKind,
    "Biscuit\\Auth\\CheckKind",
    limits::CheckKind,
    [One, All, Reject]
);
mirrored_enum!(
    TermType,
    "Biscuit\\Auth\\TermType",
    limits::TermType,
    // `String`, `Bool`, `Null` and `Array` are reserved in PHP: every case takes a `Term` suffix.
    [
        #[php(name = "IntegerTerm")]
        Integer,
        #[php(name = "StringTerm")]
        String,
        #[php(name = "DateTerm")]
        Date,
        #[php(name = "BytesTerm")]
        Bytes,
        #[php(name = "BoolTerm")]
        Bool,
        #[php(name = "SetTerm")]
        Set,
        #[php(name = "NullTerm")]
        Null,
        #[php(name = "ArrayTerm")]
        Array,
        #[php(name = "MapTerm")]
        Map,
    ]
);
mirrored_enum!(
    MapKeyType,
    "Biscuit\\Auth\\MapKeyType",
    limits::MapKeyType,
    // `String` is reserved in PHP: every case takes a `Key` suffix.
    [
        #[php(name = "IntegerKey")]
        Integer,
        #[php(name = "StringKey")]
        String,
    ]
);
mirrored_enum!(
    UnaryOpKind,
    "Biscuit\\Auth\\UnaryOpKind",
    limits::UnaryOpKind,
    [Negate, Parens, Length, TypeOf, Ffi]
);
mirrored_enum!(
    BinaryOpKind,
    "Biscuit\\Auth\\BinaryOpKind",
    limits::BinaryOpKind,
    [
        LessThan,
        GreaterThan,
        LessOrEqual,
        GreaterOrEqual,
        Equal,
        Contains,
        Prefix,
        Suffix,
        Regex,
        Add,
        Sub,
        Mul,
        Div,
        // `And` and `Or` are reserved in PHP. They evaluate both operands, unlike `LazyAnd` and `LazyOr`.
        #[php(name = "EagerAnd")]
        And,
        #[php(name = "EagerOr")]
        Or,
        Intersection,
        Union,
        BitwiseAnd,
        BitwiseOr,
        BitwiseXor,
        NotEqual,
        HeterogeneousEqual,
        HeterogeneousNotEqual,
        LazyAnd,
        LazyOr,
        All,
        Any,
        Get,
        Ffi,
        TryOr,
    ]
);

// PHP enum cases hold no data: `limits::ScopeKind::PublicKey(algorithm)` has one case per algorithm.
#[php_enum]
#[php(name = "Biscuit\\Auth\\ScopeKind")]
pub enum ScopeKind {
    Authority,
    Previous,
    #[php(name = "Ed25519PublicKey")]
    Ed25519PublicKey,
    #[php(name = "Secp256r1PublicKey")]
    Secp256r1PublicKey,
    #[php(name = "Secp384r1PublicKey")]
    Secp384r1PublicKey,
}

impl From<ScopeKind> for limits::ScopeKind {
    fn from(scope: ScopeKind) -> Self {
        match scope {
            ScopeKind::Authority => Self::Authority,
            ScopeKind::Previous => Self::Previous,
            ScopeKind::Ed25519PublicKey => Self::PublicKey(limits::Algorithm::Ed25519),
            ScopeKind::Secp256r1PublicKey => Self::PublicKey(limits::Algorithm::Secp256r1),
            ScopeKind::Secp384r1PublicKey => Self::PublicKey(limits::Algorithm::Secp384r1),
        }
    }
}

macro_rules! set_max {
    ($limits:ident, $($field:ident = $value:ident),+ $(,)?) => {
        $(
            if let Some(value) = $value {
                $limits.$field = non_negative(value, stringify!($value))?;
            }
        )+
    };
}

macro_rules! set_flags {
    ($limits:ident, $($field:ident = $value:ident),+ $(,)?) => {
        $(
            if let Some(value) = $value {
                $limits.$field = value;
            }
        )+
    };
}

macro_rules! set_allowed {
    ($limits:ident, $($field:ident = $value:ident),+ $(,)?) => {
        $(
            if let Some(values) = $value {
                $limits.$field = Some(values.into_iter().map(Into::into).collect());
            }
        )+
    };
}

// Generates `__construct` (starts from `allow_everything`) and `allowNothing` (starts from
// `allow_nothing`) with the same PHP named arguments. `$body` applies the arguments to `$limits`.
macro_rules! limits_constructors {
    (
        $class:ident,
        $inner:ty,
        |$limits:ident| ($($arg:ident: $ty:ty),+ $(,)?) $body:block
    ) => {
        impl $class {
            #[expect(
                clippy::too_many_arguments,
                reason = "one PHP named argument per upstream limit"
            )]
            fn restrict(mut $limits: $inner, $($arg: Option<$ty>),+) -> PhpResult<Self> {
                $body
                Ok(Self($limits))
            }
        }

        #[php_impl]
        impl $class {
            #[expect(
                clippy::too_many_arguments,
                reason = "one PHP named argument per upstream limit"
            )]
            pub fn __construct($($arg: Option<$ty>),+) -> PhpResult<Self> {
                Self::restrict(<$inner>::allow_everything(), $($arg),+)
            }

            #[expect(
                clippy::too_many_arguments,
                reason = "one PHP named argument per upstream limit"
            )]
            pub fn allow_nothing($($arg: Option<$ty>),+) -> PhpResult<Self> {
                Self::restrict(<$inner>::allow_nothing(), $($arg),+)
            }
        }
    };
}

#[php_class]
#[php(name = "Biscuit\\Auth\\BlockLimits")]
#[derive(Debug, Clone)]
pub struct BlockLimits(biscuit_auth::BlockLimits);

limits_constructors!(
    BlockLimits,
    biscuit_auth::BlockLimits,
    |limits| (
        maxBlockSize: i64,
        maxFacts: i64,
        maxRules: i64,
        maxChecks: i64,
        maxSymbolsPerBlock: i64,
        maxPublicKeysPerBlock: i64,
        maxContextLength: i64,
        maxQueriesPerCheck: i64,
        maxPredicatesPerBody: i64,
        maxExpressionsPerBody: i64,
        maxOpsPerExpression: i64,
        maxTermsPerPredicate: i64,
        maxNameLength: i64,
        maxBytesLength: i64,
        maxStringLength: i64,
        maxSetLength: i64,
        maxArrayLength: i64,
        maxMapLength: i64,
        allowClosures: bool,
        allowedCheckKinds: Vec<CheckKind>,
        allowedTermTypes: Vec<TermType>,
        allowedMapKeyTypes: Vec<MapKeyType>,
        allowedUnaryOps: Vec<UnaryOpKind>,
        allowedBinaryOps: Vec<BinaryOpKind>,
        allowedTrustingScopes: Vec<ScopeKind>,
        allowedUnaryExternalFunctions: Vec<String>,
        allowedBinaryExternalFunctions: Vec<String>,
    ) {
        set_max!(
            limits,
            max_block_size = maxBlockSize,
            max_facts = maxFacts,
            max_rules = maxRules,
            max_checks = maxChecks,
            max_symbols_per_block = maxSymbolsPerBlock,
            max_public_keys_per_block = maxPublicKeysPerBlock,
            max_context_length = maxContextLength,
            max_queries_per_check = maxQueriesPerCheck,
            max_predicates_per_body = maxPredicatesPerBody,
            max_expressions_per_body = maxExpressionsPerBody,
            max_ops_per_expression = maxOpsPerExpression,
            max_terms_per_predicate = maxTermsPerPredicate,
            max_name_length = maxNameLength,
            max_bytes_length = maxBytesLength,
            max_string_length = maxStringLength,
            max_set_length = maxSetLength,
            max_array_length = maxArrayLength,
            max_map_length = maxMapLength,
        );
        set_flags!(limits, allow_closures = allowClosures);
        set_allowed!(
            limits,
            allowed_check_kinds = allowedCheckKinds,
            allowed_term_types = allowedTermTypes,
            allowed_map_key_types = allowedMapKeyTypes,
            allowed_unary_ops = allowedUnaryOps,
            allowed_binary_ops = allowedBinaryOps,
            allowed_trusting_scopes = allowedTrustingScopes,
            allowed_unary_external_functions = allowedUnaryExternalFunctions,
            allowed_binary_external_functions = allowedBinaryExternalFunctions,
        );
    }
);

#[php_class]
#[php(name = "Biscuit\\Auth\\DeserializationLimits")]
#[derive(Debug, Clone)]
pub struct DeserializationLimits(biscuit_auth::DeserializationLimits);

impl DeserializationLimits {
    pub(crate) fn or_allow_everything(
        limits: Option<&Self>,
    ) -> Cow<'_, biscuit_auth::DeserializationLimits> {
        limits.map_or_else(
            || Cow::Owned(biscuit_auth::DeserializationLimits::allow_everything()),
            |limits| Cow::Borrowed(&limits.0),
        )
    }
}

limits_constructors!(
    DeserializationLimits,
    biscuit_auth::DeserializationLimits,
    |limits| (
        maxTokenSize: i64,
        maxBlocks: i64,
        minSignatureVersion: i64,
        allowSealedTokens: bool,
        allowUnsealedTokens: bool,
        allowAttenuationsWithExternalSignatures: bool,
        allowAttenuationsWithoutExternalSignatures: bool,
        allowedInternalSigningAlgorithms: Vec<Algorithm>,
        allowedExternalSigningAlgorithms: Vec<Algorithm>,
        authority: &BlockLimits,
        attenuations: &BlockLimits,
    ) {
        set_max!(
            limits,
            max_token_size = maxTokenSize,
            max_blocks = maxBlocks,
        );
        if let Some(version) = minSignatureVersion {
            limits.min_signature_version = non_negative::<u64>(version, "minSignatureVersion")?
                .try_into()
                .unwrap_or(u32::MAX);
        }
        set_flags!(
            limits,
            allow_sealed_tokens = allowSealedTokens,
            allow_unsealed_tokens = allowUnsealedTokens,
            allow_attenuations_with_external_signatures = allowAttenuationsWithExternalSignatures,
            allow_attenuations_without_external_signatures =
                allowAttenuationsWithoutExternalSignatures,
        );
        set_allowed!(
            limits,
            allowed_internal_signing_algorithms = allowedInternalSigningAlgorithms,
            allowed_external_signing_algorithms = allowedExternalSigningAlgorithms,
        );
        if let Some(block_limits) = authority {
            limits.authority = block_limits.0.clone();
        }
        if let Some(block_limits) = attenuations {
            limits.attenuations = block_limits.0.clone();
        }
    }
);

#[php_class]
#[php(name = "Biscuit\\Auth\\AuthorizerLimits")]
#[derive(Debug, Clone)]
pub struct AuthorizerLimits {
    max_facts: Option<u64>,
    max_iterations: Option<u64>,
    max_time: Option<Duration>,
    max_steps: Option<u64>,
}

#[php_impl]
impl AuthorizerLimits {
    pub fn __construct(
        maxFacts: Option<i64>,
        maxIterations: Option<i64>,
        maxTime: Option<f64>,
        maxSteps: Option<i64>,
    ) -> PhpResult<Self> {
        let max = |value: Option<i64>, name| value.map(|v| non_negative(v, name)).transpose();
        Ok(Self {
            max_facts: max(maxFacts, "maxFacts")?,
            max_iterations: max(maxIterations, "maxIterations")?,
            max_time: maxTime
                .map(Duration::try_from_secs_f64)
                .transpose()
                .map_err(|_| {
                    value_error("maxTime must be a finite, non-negative number of seconds")
                })?,
            max_steps: max(maxSteps, "maxSteps")?,
        })
    }
}

impl AuthorizerLimits {
    pub(crate) fn or(
        &self,
        base: &biscuit_auth::AuthorizerLimits,
    ) -> biscuit_auth::AuthorizerLimits {
        biscuit_auth::AuthorizerLimits {
            max_facts: self.max_facts.unwrap_or(base.max_facts),
            max_iterations: self.max_iterations.unwrap_or(base.max_iterations),
            max_time: self.max_time.unwrap_or(base.max_time),
            max_steps: self.max_steps.unwrap_or(base.max_steps),
        }
    }
}
