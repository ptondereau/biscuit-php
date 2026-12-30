use biscuit_auth::ThirdPartyBlock as BiscuitThirdPartyBlock;
use ext_php_rs::binary_slice::BinarySlice;
use ext_php_rs::prelude::*;

use crate::builders::BlockBuilder;
use crate::errors::{FormatKind, ResultExt};
use crate::helpers::get_builder;
use crate::keys::PrivateKey;

#[php_class]
#[php(name = "Biscuit\\Auth\\ThirdPartyRequest")]
pub struct ThirdPartyRequest(pub(crate) biscuit_auth::ThirdPartyRequest);

#[php_impl]
impl ThirdPartyRequest {
    pub fn from_bytes(data: BinarySlice<u8>) -> PhpResult<Self> {
        Ok(Self(
            biscuit_auth::ThirdPartyRequest::deserialize(data.as_ref())
                .format(FormatKind::Bytes)?,
        ))
    }

    pub fn from_base64(data: &str) -> PhpResult<Self> {
        Ok(Self(
            biscuit_auth::ThirdPartyRequest::deserialize_base64(data).format(FormatKind::Base64)?,
        ))
    }

    pub fn to_bytes(&self) -> PhpResult<Vec<u8>> {
        Ok(self.0.serialize().format(FormatKind::Bytes)?)
    }

    pub fn to_base64(&self) -> PhpResult<String> {
        Ok(self.0.serialize_base64().format(FormatKind::Base64)?)
    }

    #[php(sensitive(private_key))]
    pub fn create_block(
        &self,
        private_key: &PrivateKey,
        block: &BlockBuilder,
    ) -> PhpResult<ThirdPartyBlock> {
        let signed = self
            .0
            .clone()
            .create_block(&private_key.0, get_builder(&block.0)?.clone())
            .third_party()?;
        Ok(ThirdPartyBlock(signed))
    }
}

#[php_class]
#[php(name = "Biscuit\\Auth\\ThirdPartyBlock")]
#[derive(Clone)]
pub struct ThirdPartyBlock(pub(crate) BiscuitThirdPartyBlock);

#[php_impl]
impl ThirdPartyBlock {
    pub fn from_bytes(data: BinarySlice<u8>) -> PhpResult<Self> {
        Ok(Self(
            BiscuitThirdPartyBlock::deserialize(data.as_ref()).format(FormatKind::Bytes)?,
        ))
    }

    pub fn from_base64(data: &str) -> PhpResult<Self> {
        Ok(Self(
            BiscuitThirdPartyBlock::deserialize_base64(data).format(FormatKind::Base64)?,
        ))
    }

    pub fn to_bytes(&self) -> PhpResult<Vec<u8>> {
        Ok(self.0.serialize().format(FormatKind::Bytes)?)
    }

    pub fn to_base64(&self) -> PhpResult<String> {
        Ok(self.0.serialize_base64().format(FormatKind::Base64)?)
    }
}
