<?php

use PHPUnit\Framework\TestCase;
use IndodanaCommon\Validation\Validator;

// Keep PHP 5.6 syntax: the common package is still tested on PHP 5.6
class ValidatorTest extends TestCase
{
  private function check(array $rule, $value)
  {
    return Validator::create(['field' => $value])->key('field', $rule)->isSuccess();
  }

  public function testMissingRequiredKeyIsAnError()
  {
    $validator = Validator::create([])->key('field', Validator::stringNotEmpty());

    $this->assertFalse($validator->isSuccess());
    $this->assertEquals(['field' => 'field must be present'], $validator->getErrors());
  }

  public function testMissingOptionalKeyIsNotAnError()
  {
    $validator = Validator::create([])->key('field', Validator::stringNotEmpty(), false);

    $this->assertTrue($validator->isSuccess());
  }

  public function testInvalidValueUsesRuleMessageWithKeyName()
  {
    $validator = Validator::create(['storeEmail' => 'nope'])->key('storeEmail', Validator::email());

    $this->assertEquals(['storeEmail' => 'storeEmail must not be empty and valid email'], $validator->getErrors());
    $this->assertEquals('storeEmail must not be empty and valid email', $validator->printErrorMessages());
  }

  public function testCollectsErrorsForEveryInvalidKey()
  {
    $validator = Validator::create(['a' => '', 'b' => 'ok', 'c' => []])
      ->key('a', Validator::stringNotEmpty())
      ->key('b', Validator::stringNotEmpty())
      ->key('c', Validator::arrayNotEmpty());

    $this->assertEquals(['a', 'c'], array_keys($validator->getErrors()));
  }

  public function stringNotEmptyProvider()
  {
    return [
      'text'             => ['Store', true],
      'text with spaces' => ['  Store  ', true],
      'empty string'     => ['', false],
      'whitespace only'  => [" \t\n", false],
      'null'             => [null, false],
      'int'              => [123, false],
      'array'            => [['a'], false],
    ];
  }

  /**
   * @dataProvider stringNotEmptyProvider
   */
  public function testStringNotEmpty($value, $expected)
  {
    $this->assertSame($expected, $this->check(Validator::stringNotEmpty(), $value));
  }

  public function numberTypeProvider()
  {
    return [
      'int'            => [500000, true],
      'zero'           => [0, true],
      'float'          => [500000.5, true],
      // Magento returns amounts as strings, so callers must cast before validating
      'numeric string' => ['500000.0000', false],
      'empty string'   => ['', false],
      'null'           => [null, false],
      'bool'           => [true, false],
    ];
  }

  /**
   * @dataProvider numberTypeProvider
   */
  public function testNumberType($value, $expected)
  {
    $this->assertSame($expected, $this->check(Validator::numberType(), $value));
  }

  public function arrayNotEmptyProvider()
  {
    return [
      'list'         => [[1], true],
      'map'          => [['a' => 1], true],
      'empty array'  => [[], false],
      'string'       => ['a', false],
      'null'         => [null, false],
    ];
  }

  /**
   * @dataProvider arrayNotEmptyProvider
   */
  public function testArrayNotEmpty($value, $expected)
  {
    $this->assertSame($expected, $this->check(Validator::arrayNotEmpty(), $value));
  }

  public function emailProvider()
  {
    return [
      'valid'          => ['shop@example.com', true],
      'subdomain'      => ['shop@mail.example.co.id', true],
      'no at sign'     => ['shop.example.com', false],
      'no domain'      => ['shop@', false],
      'empty string'   => ['', false],
      'whitespace'     => [' ', false],
      'null'           => [null, false],
    ];
  }

  /**
   * @dataProvider emailProvider
   */
  public function testEmail($value, $expected)
  {
    $this->assertSame($expected, $this->check(Validator::email(), $value));
  }

  public function domainProvider()
  {
    return [
      'domain'             => ['example.com', true],
      'subdomain'          => ['shop.example.co.id', true],
      'hyphen'             => ['my-shop.example.com', true],
      'upper case'         => ['Shop.Example.COM', true],
      'punycode'           => ['xn--bcher-kva.example', true],
      'https scheme'       => ['https://shop.example.com', false],
      'http scheme'        => ['http://shop.example.com', false],
      'port'               => ['shop.example.com:8080', false],
      'path'               => ['shop.example.com/store', false],
      'trailing dot'       => ['example.com.', false],
      'localhost'          => ['localhost', false],
      'single label'       => ['shop', false],
      'ipv4'               => ['127.0.0.1', false],
      'leading hyphen'     => ['-shop.example.com', false],
      'unicode idn'        => ['bücher.example', false],
      'empty string'       => ['', false],
      'whitespace'         => [' ', false],
      'null'               => [null, false],
    ];
  }

  /**
   * @dataProvider domainProvider
   */
  public function testDomain($value, $expected)
  {
    $this->assertSame($expected, $this->check(Validator::domain(), $value));
  }

  public function inProvider()
  {
    return [
      'allowed'        => ['SANDBOX', true],
      'other allowed'  => ['PRODUCTION', true],
      'wrong case'     => ['sandbox', false],
      'not allowed'    => ['STAGING', false],
      'empty string'   => ['', false],
      'null'           => [null, false],
    ];
  }

  /**
   * @dataProvider inProvider
   */
  public function testIn($value, $expected)
  {
    $this->assertSame($expected, $this->check(Validator::in(['SANDBOX', 'PRODUCTION']), $value));
  }

  public function testInIsStrict()
  {
    $this->assertFalse($this->check(Validator::in([1, 2]), '1'));
  }

  public function indonesianPostalCodeProvider()
  {
    return [
      'string'       => ['12345', true],
      'int'          => [12345, true],
      'leading zero' => ['01234', true],
      'four digits'  => ['1234', false],
      'six digits'   => ['123456', false],
      'letters'      => ['1234a', false],
      'spaces'       => [' 12345 ', false],
      'empty string' => ['', false],
      'null'         => [null, false],
      'float'        => [12345.0, false],
    ];
  }

  /**
   * @dataProvider indonesianPostalCodeProvider
   */
  public function testIndonesianPostalCode($value, $expected)
  {
    $this->assertSame($expected, $this->check(Validator::indonesianPostalCode(), $value));
  }
}
