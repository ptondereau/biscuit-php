use std::str::FromStr;

use biscuit_auth::builder::Algorithm as BiscuitAlgorithm;
use ext_php_rs::binary_slice::BinarySlice;
use ext_php_rs::error::php_error;
use ext_php_rs::flags::ErrorType;
use ext_php_rs::prelude::*;

use crate::errors::{BiscuitError, KeyKind, ResultExt, StaticError};

#[php_enum]
#[php(name = "Biscuit\\Auth\\Algorithm")]
pub enum Algorithm {
    #[php(value = 0)]
    Ed25519,
    #[php(name = "Secp256r1", value = 1)]
    Secp256r1,
    #[php(name = "Secp384r1", value = 2)]
    Secp384r1,
}

impl From<Algorithm> for BiscuitAlgorithm {
    fn from(alg: Algorithm) -> Self {
        match alg {
            Algorithm::Ed25519 => BiscuitAlgorithm::Ed25519,
            Algorithm::Secp256r1 => BiscuitAlgorithm::Secp256r1,
            Algorithm::Secp384r1 => BiscuitAlgorithm::Secp384r1,
        }
    }
}

impl Algorithm {
    fn from_upstream(algorithm: BiscuitAlgorithm, kind: KeyKind) -> Result<Self, BiscuitError> {
        match algorithm {
            BiscuitAlgorithm::Ed25519 => Ok(Self::Ed25519),
            BiscuitAlgorithm::Secp256r1 => Ok(Self::Secp256r1),
            BiscuitAlgorithm::Secp384r1 => Ok(Self::Secp384r1),
            _ => Err(StaticError("unsupported key algorithm")).key(kind),
        }
    }
}

const KEY_PAIR_DEPRECATION: &str = "KeyPair is deprecated, use Biscuit\\Auth\\PrivateKey instead";

#[php_class]
#[php(name = "Biscuit\\Auth\\KeyPair")]
#[derive(Debug)]
pub struct KeyPair(biscuit_auth::PrivateKey);

#[php_impl]
impl KeyPair {
    pub fn __construct(alg: Option<Algorithm>) -> Self {
        php_error(&ErrorType::Deprecated, KEY_PAIR_DEPRECATION);
        let algorithm = alg.unwrap_or(Algorithm::Ed25519).into();
        Self(biscuit_auth::PrivateKey::new_with_algorithm(algorithm))
    }

    #[php(sensitive(private_key))]
    pub fn from_private_key(private_key: &PrivateKey) -> Self {
        php_error(&ErrorType::Deprecated, KEY_PAIR_DEPRECATION);
        Self(private_key.0.clone())
    }

    pub fn get_public_key(&self) -> PublicKey {
        PublicKey(self.0.public())
    }

    pub fn get_private_key(&self) -> PrivateKey {
        PrivateKey(self.0.clone())
    }
}

#[php_class]
#[php(name = "Biscuit\\Auth\\PublicKey")]
#[derive(Debug, Clone, Copy)]
pub struct PublicKey(pub(crate) biscuit_auth::PublicKey);

#[php_impl]
impl PublicKey {
    pub fn __construct(data: &str) -> PhpResult<Self> {
        Ok(Self(
            biscuit_auth::PublicKey::from_str(data).key(KeyKind::PublicKey)?,
        ))
    }

    pub fn from_bytes(data: BinarySlice<u8>, alg: Option<Algorithm>) -> PhpResult<Self> {
        let algorithm = alg.unwrap_or(Algorithm::Ed25519).into();
        Ok(Self(
            biscuit_auth::PublicKey::from_bytes(data.as_ref(), algorithm)
                .key(KeyKind::PublicKey)?,
        ))
    }

    pub fn from_pem(pem: &str) -> PhpResult<Self> {
        Ok(Self(
            biscuit_auth::PublicKey::from_pem(pem).key(KeyKind::PublicKey)?,
        ))
    }

    pub fn from_der(der: BinarySlice<u8>) -> PhpResult<Self> {
        Ok(Self(
            biscuit_auth::PublicKey::from_der(der.as_ref()).key(KeyKind::PublicKey)?,
        ))
    }

    pub fn to_bytes(&self) -> Vec<u8> {
        self.0.to_bytes()
    }

    pub fn get_algorithm(&self) -> PhpResult<Algorithm> {
        Ok(Algorithm::from_upstream(
            self.0.algorithm(),
            KeyKind::PublicKey,
        )?)
    }

    pub fn to_pem(&self) -> PhpResult<String> {
        Ok(self.0.to_pem().key(KeyKind::PublicKey)?)
    }

    pub fn to_der(&self) -> PhpResult<Vec<u8>> {
        Ok(self.0.to_der().key(KeyKind::PublicKey)?)
    }

    pub fn to_hex(&self) -> String {
        self.0.to_string()
    }

    pub fn __to_string(&self) -> String {
        self.0.to_string()
    }
}

#[php_class]
#[php(name = "Biscuit\\Auth\\PrivateKey")]
#[derive(Debug, Clone)]
pub struct PrivateKey(pub(crate) biscuit_auth::PrivateKey);

#[php_impl]
impl PrivateKey {
    #[php(sensitive(data))]
    pub fn __construct(data: &str) -> PhpResult<Self> {
        Ok(Self(
            biscuit_auth::PrivateKey::from_str(data).key(KeyKind::PrivateKey)?,
        ))
    }

    #[php(sensitive(data))]
    pub fn from_bytes(data: BinarySlice<u8>, alg: Option<Algorithm>) -> PhpResult<Self> {
        let algorithm = alg.unwrap_or(Algorithm::Ed25519).into();
        Ok(Self(
            biscuit_auth::PrivateKey::from_bytes(data.as_ref(), algorithm)
                .key(KeyKind::PrivateKey)?,
        ))
    }

    #[php(sensitive(pem))]
    pub fn from_pem(pem: &str) -> PhpResult<Self> {
        Ok(Self(
            biscuit_auth::PrivateKey::from_pem(pem).key(KeyKind::PrivateKey)?,
        ))
    }

    #[php(sensitive(der))]
    pub fn from_der(der: BinarySlice<u8>) -> PhpResult<Self> {
        Ok(Self(
            biscuit_auth::PrivateKey::from_der(der.as_ref()).key(KeyKind::PrivateKey)?,
        ))
    }

    pub fn generate(alg: Option<Algorithm>) -> Self {
        let algorithm = alg.unwrap_or(Algorithm::Ed25519).into();
        Self(biscuit_auth::PrivateKey::new_with_algorithm(algorithm))
    }

    pub fn get_public_key(&self) -> PublicKey {
        PublicKey(self.0.public())
    }

    pub fn to_bytes(&self) -> Vec<u8> {
        self.0.to_bytes().to_vec()
    }

    pub fn get_algorithm(&self) -> PhpResult<Algorithm> {
        Ok(Algorithm::from_upstream(
            self.0.algorithm(),
            KeyKind::PrivateKey,
        )?)
    }

    pub fn to_pem(&self) -> PhpResult<String> {
        Ok(self.0.to_pem().key(KeyKind::PrivateKey)?.to_string())
    }

    pub fn to_der(&self) -> PhpResult<Vec<u8>> {
        Ok(self.0.to_der().key(KeyKind::PrivateKey)?.to_vec())
    }

    pub fn to_hex(&self) -> String {
        self.0.to_prefixed_string()
    }

    pub fn __to_string(&self) -> String {
        self.0.to_prefixed_string()
    }
}
