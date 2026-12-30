use biscuit_auth::ThirdPartyBlock as BiscuitThirdPartyBlock;
use ext_php_rs::binary_slice::BinarySlice;
use ext_php_rs::prelude::*;

use crate::builders::BlockBuilder;
use crate::errors::{BiscuitError, FormatKind, ResultExt};
use crate::helpers::get_builder;
use crate::keys::PrivateKey;

#[php_class]
#[php(name = "Biscuit\\Auth\\ThirdPartyRequest")]
pub struct ThirdPartyRequest(pub(crate) Option<biscuit_auth::ThirdPartyRequest>);

impl ThirdPartyRequest {
    fn get(&self) -> Result<&biscuit_auth::ThirdPartyRequest, BiscuitError> {
        self.0.as_ref().ok_or_else(request_consumed)
    }
}

fn request_consumed() -> BiscuitError {
    BiscuitError::BuilderConsumed("third-party request has already been consumed")
}

#[php_impl]
impl ThirdPartyRequest {
    pub fn from_bytes(data: BinarySlice<u8>) -> PhpResult<Self> {
        Ok(Self(Some(
            biscuit_auth::ThirdPartyRequest::deserialize(data.as_ref())
                .format(FormatKind::Bytes)?,
        )))
    }

    pub fn from_base64(data: &str) -> PhpResult<Self> {
        Ok(Self(Some(
            biscuit_auth::ThirdPartyRequest::deserialize_base64(data).format(FormatKind::Base64)?,
        )))
    }

    pub fn to_bytes(&self) -> PhpResult<Vec<u8>> {
        Ok(self.get()?.serialize().format(FormatKind::Bytes)?)
    }

    pub fn to_base64(&self) -> PhpResult<String> {
        Ok(self.get()?.serialize_base64().format(FormatKind::Base64)?)
    }

    #[php(sensitive(private_key))]
    pub fn create_block(
        &mut self,
        private_key: &PrivateKey,
        block: &BlockBuilder,
    ) -> PhpResult<ThirdPartyBlock> {
        let request = self.0.take().ok_or_else(request_consumed)?;

        let signed = request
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
