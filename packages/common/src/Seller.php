<?php

namespace IndodanaCommon;

use IndodanaCommon\Exceptions\IndodanaCommonException;
use IndodanaCommon\Validation\Validator;

class Seller
{
  private $id;
  private $payload;

  public function __construct($input = [])
  {
    $validator = Validator::create($input)
      ->key('url', Validator::stringNotEmpty());

    if (!$validator->isSuccess()) {
      throw new IndodanaCommonException($validator->printErrorMessages());
    }

    $this->id = md5($input['url']);

    $this->payload = array_merge($input, [
      'id' => $this->id
    ]);
  }

  public function getId()
  {
    return $this->id;
  }

  public function getPayload()
  {
    return $this->payload;
  }
}
