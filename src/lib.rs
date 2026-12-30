#![cfg_attr(windows, feature(abi_vectorcall))]

mod authorization;
mod authorizer;
mod biscuit;
mod builders;
mod datalog;
mod errors;
mod helpers;
mod keys;
mod limits;
mod third_party;

pub use authorization::*;
pub use authorizer::*;
pub use biscuit::*;
pub use builders::*;
pub use datalog::*;
pub use errors::*;
pub use helpers::*;
pub use keys::*;
pub use limits::*;
pub use third_party::*;

use ext_php_rs::zend::ModuleEntry;
use ext_php_rs::{info_table_end, info_table_row, info_table_start, prelude::*};

pub extern "C" fn php_module_info(_module: *mut ModuleEntry) {
    info_table_start!();
    info_table_row!("ext-biscuit_php", "enabled");
    info_table_row!("version", env!("CARGO_PKG_VERSION"));
    info_table_row!("biscuit-auth version", "7.1.0");
    info_table_end!();
}

#[php_module]
pub fn get_module(module: ModuleBuilder) -> ModuleBuilder {
    module
        .info_function(php_module_info)
        .enumeration::<Algorithm>()
        .enumeration::<CheckKind>()
        .enumeration::<TermType>()
        .enumeration::<MapKeyType>()
        .enumeration::<UnaryOpKind>()
        .enumeration::<BinaryOpKind>()
        .enumeration::<ScopeKind>()
        .class::<Biscuit>()
        .class::<UnverifiedBiscuit>()
        .class::<BlockLimits>()
        .class::<DeserializationLimits>()
        .class::<AuthorizerLimits>()
        .class::<Authorizer>()
        .class::<AuthorizerBuilder>()
        .class::<BiscuitBuilder>()
        .class::<BlockBuilder>()
        .class::<ThirdPartyRequest>()
        .class::<ThirdPartyBlock>()
        .class::<Rule>()
        .class::<Fact>()
        .class::<Bytes>()
        .class::<Check>()
        .class::<Policy>()
        .class::<ParseError>()
        .class::<KeyPair>()
        .class::<PublicKey>()
        .class::<PrivateKey>()
        .class::<BiscuitException>()
        .class::<KeyException>()
        .class::<PublicKeyException>()
        .class::<PrivateKeyException>()
        .class::<DatalogException>()
        .class::<FactException>()
        .class::<RuleException>()
        .class::<CheckException>()
        .class::<PolicyException>()
        .class::<TermException>()
        .class::<ScopeException>()
        .class::<FormatException>()
        .class::<Base64Exception>()
        .class::<BytesException>()
        .class::<SignatureException>()
        .class::<SnapshotException>()
        .class::<DeserializationLimitException>()
        .class::<BuildException>()
        .class::<BiscuitBuildException>()
        .class::<BlockAppendException>()
        .class::<AuthorizerBuildException>()
        .class::<ThirdPartyBlockAppendException>()
        .class::<BuilderStateException>()
        .class::<ThirdPartyException>()
        .class::<MatchedPolicy>()
        .class::<FailedCheck>()
        .class::<AuthorizationException>()
        .class::<RunLimitException>()
}
