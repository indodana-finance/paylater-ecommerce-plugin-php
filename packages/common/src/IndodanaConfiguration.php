<?php

namespace IndodanaCommon;

use IndodanaCommon\IndodanaConstant;
use IndodanaCommon\Validation\Validator;

class IndodanaConfiguration
{
  private $errors;

  public function __construct(array $config = [])
  {
    $validator = Validator::create($config)
      ->key('storeName', Validator::stringNotEmpty())
      ->key('storeUrl', Validator::domain())
      ->key('storeEmail', Validator::email())
      ->key('storePhone', Validator::stringNotEmpty())
      ->key('storeCountryCode', Validator::in(IndodanaConstant::getCountryCodes()))
      ->key('storeCity', Validator::stringNotEmpty())
      ->key('storeAddress', Validator::stringNotEmpty())
      ->key('storePostalCode', Validator::indonesianPostalCode())
      ->key('apiKey', Validator::stringNotEmpty())
      ->key('apiSecret', Validator::stringNotEmpty())
      ->key('environment', Validator::in(IndodanaConstant::getEnvironments()))
      ->key('defaultOrderPendingStatus', Validator::stringNotEmpty())
      ->key('defaultOrderSuccessStatus', Validator::stringNotEmpty())
      ->key('defaultOrderFailedStatus', Validator::stringNotEmpty());

    $this->setErrors($validator);
  }

  private function setErrors(Validator $validator)
  {
    $frontendConfigMapping = IndodanaConstant::getFrontendConfigMapping();
    $frontendValidationMessages = [];

    foreach ($validator->getErrors() as $configKey => $validationMessage) {
      $frontendValidationMessages[$configKey] = str_replace(
        $configKey,
        isset($frontendConfigMapping[$configKey]) ? $frontendConfigMapping[$configKey] : $configKey,
        $validationMessage
      );
    }

    $this->errors = $frontendValidationMessages;
  }

  public function getValidationResult()
  {
    return [
      'errors' => $this->errors
    ];
  }
}
