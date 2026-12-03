<?php

namespace IndodanaCommon\Validation;

class Validator
{
  private $input;
  private $errors = [];

  public function __construct(array $input)
  {
    $this->input = $input;
  }

  public static function create(array $input)
  {
    return new self($input);
  }

  public function key($name, array $rule, $required = true)
  {
    if (!array_key_exists($name, $this->input)) {
      if ($required) {
        $this->errors[$name] = "{$name} must be present";
      }

      return $this;
    }

    if (!call_user_func($rule['check'], $this->input[$name])) {
      $this->errors[$name] = str_replace('{{name}}', $name, $rule['message']);
    }

    return $this;
  }

  public function isSuccess()
  {
    return empty($this->errors);
  }

  public function getErrors()
  {
    return $this->errors;
  }

  public function printErrorMessages()
  {
    return implode(', ', $this->getErrors());
  }

  public static function stringNotEmpty()
  {
    return [
      'message' => '{{name}} must not be empty and contain text',
      'check' => function ($value) {
        return is_string($value) && trim($value) !== '';
      }
    ];
  }

  public static function numberType()
  {
    return [
      'message' => '{{name}} must be a number',
      'check' => function ($value) {
        return is_int($value) || is_float($value);
      }
    ];
  }

  public static function arrayNotEmpty()
  {
    return [
      'message' => '{{name}} must not be empty and must be an array',
      'check' => function ($value) {
        return is_array($value) && !empty($value);
      }
    ];
  }

  public static function email()
  {
    return [
      'message' => '{{name}} must not be empty and valid email',
      'check' => function ($value) {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
      }
    ];
  }

  /**
   * A host name with at least two labels, e.g. "shop.example.com".
   * Rejects a scheme, port, path, IP address, "localhost" and other single-label hosts.
   */
  public static function domain()
  {
    return [
      'message' => '{{name}} must be a domain name without http:// or https://, e.g. shop.example.com',
      'check' => function ($value) {
        return is_string($value)
          && preg_match(
            '/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]([a-z0-9-]*[a-z0-9])?$/i',
            $value
          ) === 1;
      }
    ];
  }

  public static function in(array $allowedValues)
  {
    return [
      'message' => '{{name}} must be one of the allowed values',
      'check' => function ($value) use ($allowedValues) {
        return in_array($value, $allowedValues, true);
      }
    ];
  }

  public static function indonesianPostalCode()
  {
    return [
      'message' => '{{name}} must not be empty and valid Indonesia postal code',
      'check' => function ($value) {
        return (is_string($value) || is_int($value)) && preg_match('/^\d{5}$/', (string) $value) === 1;
      }
    ];
  }
}
