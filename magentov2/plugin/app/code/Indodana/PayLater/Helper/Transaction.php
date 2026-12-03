<?php

namespace Indodana\PayLater\Helper;
use IndodanaCommon\IndodanaInterface;
use IndodanaCommon\IndodanaCommon;
use IndodanaCommon\IndodanaConstant;
use IndodanaCommon\IndodanaLogger;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem;

class Transaction extends AbstractHelper implements IndodanaInterface
{
  private $indodanaCommon;
  protected $_helper;
  protected $_customer;
  protected $_urlInterface;
  protected $imageHelperFactory;
  protected $_storeManager;
  protected $_currency;

  /// to make uniq order id between magento 2.3.5 and 2.4.0
  /// due to the same configuration (store id, apikey & secret key)
  /// remove/fill empty prefix orderid for production
  public const PREVIX_ORDERID='';

  // Indodana PayLater transaction limits (IDR)
  public const MINIMUM_TOTAL_AMOUNT = 10000;
  public const MAXIMUM_TOTAL_AMOUNT = 25000000;

  public function __construct(
    Data $helper,
    \Magento\Customer\Api\CustomerRepositoryInterface $customerRepositoryInterface,
    \Magento\Framework\UrlInterface $urlInterface,
    Filesystem $filesystem,
    \Magento\Catalog\Helper\ImageFactory $imageHelperFactory,
    \Magento\Store\Model\StoreManagerInterface $storeManager,
    \Magento\Directory\Model\Currency $currency
    )
  {
          $this->_helper = $helper;
          $this->_customer= $customerRepositoryInterface;
          $this->_urlInterface = $urlInterface;
          $this->imageHelperFactory = $imageHelperFactory;
          $this->_storeManager = $storeManager;
          $this->_currency = $currency;

          // IndodanaLogger (packages/common) writes to the INDODANA_LOG_DIR constant. It needs
          // Magento's log path, which is only known once DI runs, so it is defined here.
          // Magento's Filesystem creates the directory with the store's configured permissions.
          if (!defined('INDODANA_LOG_DIR')) {
            $logDirectory = $filesystem->getDirectoryWrite(DirectoryList::LOG);
            $logDirectory->create('Indodana');
            define('INDODANA_LOG_DIR', $logDirectory->getAbsolutePath('Indodana') . DIRECTORY_SEPARATOR);
          }
  }

  public function getIndodanaCommon()
  {
    if (!isset($this->indodanaCommon)) {
      $apiKey = $this->_helper->getApiKey();
      $apiSecret = $this->_helper->getApiSecret();
      $environment = $this->_helper->getEnvironment();

      $this->indodanaCommon = new IndodanaCommon([
        'apiKey'        => $apiKey,
        'apiSecret'     => $apiSecret,
        'environment'   => $environment,
        'seller'        => $this->getSeller()
      ]);
    }

    return $this->indodanaCommon;
  }

  public function getTotalAmount($order)
  {
    return (float) $order->getGrandTotal();
  }

  public function getMinimumTotalAmount()
  {
    return (float) self::MINIMUM_TOTAL_AMOUNT;
  }

  public function getMaximumTotalAmount()
  {
    return (float) self::MAXIMUM_TOTAL_AMOUNT;
  }

  public function getOrderCurrencyCode()
  {
     return $this->_storeManager->getStore()->getCurrentCurrencyCode();
  }

  public function getTotalDiscountAmount($order)
  {
    $totalDiscountAmount = 0;
    foreach ($order->getAllVisibleItems() as $item) {
      $totalDiscountAmount += (float) $item->getDiscountAmount();
    }

    return $totalDiscountAmount;
  }

  public function getTotalShippingAmount($order)
  {
    $shippingAddress = $order->getShippingAddress();

    if (is_null($shippingAddress)) {
      return;
    }

    // I'm not really sure whether to use getShippingInclTax() or getShippingAmount()
    // For get installment options
    $totalShippingAmount = (float) $shippingAddress->getShippingInclTax() - $shippingAddress->getShippingDiscountAmount();
    // For checkout
    if (!$totalShippingAmount) {
      $totalShippingAmount = (float) $order->getShippingInclTax() - $order->getShippingDiscountAmount();
    }

    return $totalShippingAmount;
  }

  public function getTotalTaxAmount($order)
  {
    $totalTaxAmount = 0;
    foreach ($order->getAllVisibleItems() as $item) {
      $totalTaxAmount += (float) $item->getTaxAmount();
    }

    return $totalTaxAmount;
  }

  public function getProducts($order)
  {
    // We only need parent products
    $orderItems = $order->getAllVisibleItems();
    $products = [];
    foreach($orderItems as $orderItem) {
      $product = $orderItem->getProduct();
      // For get installment options
      $quantity = $orderItem->getQty();
      // For checkout
      if (!$quantity) {
        $quantity = $orderItem->getQtyToInvoice();
      }

      $imageUrl = $this->imageHelperFactory->create()
        ->init($product, 'product_thumbnail_image')->getUrl();

      $products[] = [
        'id'        => $product->getId(),
        'name'      => $product->getName(),
        'price'     => round((float) $product->getFinalPrice(),2),
        'url'       => $product->getProductUrl(),
        'imageUrl'  => $imageUrl,
        'type'      => $product->getTypeId(),
        'quantity'  => $quantity,
        'category' =>  IndodanaConstant::DEFAULT_ITEM_CATEGORY,
        'parentId' => $this->_helper->getStoreID()
      ];
    }

    return $products;
  }

  public function getCustomerDetails($order)
  {
    $customerId = $order->getCustomerId();
    $billingAddress = $order->getBillingAddress();
    // Get phone from billing address whenever possible
    $phone = $billingAddress->getTelephone();
    $guestDetails = [
      'firstName' => $billingAddress->getFirstname(),
      'lastName'  => $billingAddress->getLastname(),
      'email'     => $billingAddress->getEmail(),
      'phone'     => $phone,
    ];

    // Guest checkout has no customer, so use the billing address instead
    if (!$customerId) {
      return $guestDetails;
    }

    try {
      $customer = $this->_customer->getById($customerId);
    } catch (NoSuchEntityException $e) {
      // The customer account was deleted after the order was placed
      IndodanaLogger::warning(sprintf(
        '[MagentoV2-Indodana\PayLater\Helper\Transaction\getCustomerDetails] Customer %s not found, using the billing address',
        $customerId
      ));

      return $guestDetails;
    }

    return [
      'firstName' => $customer->getFirstname(),
      'lastName'  => $customer->getLastname(),
      'email'     => $customer->getEmail(),
      'phone'     => $phone,
    ];
  }

  public function getBillingAddress($order)
  {
    $billingAddress  = $order->getBillingAddress();

    return [
      'firstName'     => $billingAddress->getFirstname(),
      'lastName'      => $billingAddress->getLastname(),
      'address'       => $billingAddress->getStreet(1)[0],
      'city'          => $billingAddress->getCity(),
      'postalCode'    => $billingAddress->getPostcode(),
      'phone'         => $billingAddress->getTelephone(),
      'countryCode'   => $this->countryCode($billingAddress->getCountryId())
    ];
  }

  public function getShippingAddress($order)
  {
    // Shipping address always exist even though the user ship to billing address
    $shippingAddress  = $order->getShippingAddress();

    if (is_null($shippingAddress)) {
      return;
    }

    return [
      'firstName'     => $shippingAddress->getFirstname(),
      'lastName'      => $shippingAddress->getLastname(),
      'address'       => $shippingAddress->getStreet(1)[0],
      'city'          => $shippingAddress->getCity(),
      'postalCode'    => $shippingAddress->getPostcode(),
      'phone'         => $shippingAddress->getTelephone(),
      'countryCode'   => $this->countryCode($shippingAddress->getCountryId())
    ];
  }

  public function getSeller()
  {
    $sellerName = $this->_helper->getStoreName();

    return [
      'id'      =>  $this->_helper->getStoreID(),
      'name'    => $sellerName,
      'email'   => $this->_helper->getStoreEmail(),
      'url'     => $this->_helper->getStoreUrl(),
      'address' => [
        'firstName'   => $sellerName,
        'phone'       => $this->_helper->getStorePhone(),
        'address'     => $this->_helper->getStoreAddress(),
        'city'        => $this->_helper->getStoreCity(),
        'postalCode'  => $this->_helper->getStorePostalCode(),
        'countryCode' => $this->_helper->getStoreCountryCode()
      ]
    ];
  }

  public function getInstallmentOptions($order)
  {
    return $this->getIndodanaCommon()->getInstallmentOptions([
      'totalAmount'    => $this->getTotalAmount($order),
      'discountAmount' => $this->getTotalDiscountAmount($order),
      'shippingAmount' => $this->getTotalShippingAmount($order),
      'taxAmount'      => $this->getTotalTaxAmount($order),
      'products'       => $this->getProducts($order)
    ]);
  }

  public function checkOut($order,$paytype){
    $approvedNotificationUrl = $this->_urlInterface->getUrl('rest/V1/indodanapayment') .'notify/';
    $cancellationRedirectUrl = $this->_urlInterface->getUrl('indodanapayment/index/cancel');
    $backToStoreUrl = $this->_urlInterface->getUrl('checkout/onepage/success');

    $roundAmount = ceil($this->getTotalAmount($order)) - $this->getTotalAmount($order);
    $roundAmount = round($roundAmount,2);

    return $this->getIndodanaCommon()->checkout(
       [
       'merchantOrderId'         => Transaction::PREVIX_ORDERID . $order->getRealOrderId(),
       'totalAmount'             => ceil($this->getTotalAmount($order)),
       'discountAmount'          => round($this->getTotalDiscountAmount($order),2),
       'shippingAmount'          => round($this->getTotalShippingAmount($order),2),
       'taxAmount'               => round($this->getTotalTaxAmount($order),2),
       'adminFeeAmount'          => 0,
       'insuranceFeeAmount'      => 0,
       'additionalFeeAmount'     => $roundAmount,
       'products'                => $this->getProducts($order),
       'customerDetails'         => $this->getCustomerDetails($order),
       'billingAddress'          => $this->getBillingAddress($order),
       'shippingAddress'         => $this->getShippingAddress($order),
       'approvedNotificationUrl' => $approvedNotificationUrl,
       'cancellationRedirectUrl' => $cancellationRedirectUrl,
       'backToStoreUrl'          => $backToStoreUrl,
       'paymentType'             => $paytype
       ]
     );
  }

  public function getOrderID($order){
      return $this->_helper->getStoreID().'-'.$order->getId();
  }


  private function countryCode($country_code)
  {
    // 3 digits country codes
    $cc_three = array(
      'AF' => 'AFG',
      'AX' => 'ALA',
      'AL' => 'ALB',
      'DZ' => 'DZA',
      'AD' => 'AND',
      'AO' => 'AGO',
      'AI' => 'AIA',
      'AQ' => 'ATA',
      'AG' => 'ATG',
      'AR' => 'ARG',
      'AM' => 'ARM',
      'AW' => 'ABW',
      'AU' => 'AUS',
      'AT' => 'AUT',
      'AZ' => 'AZE',
      'BS' => 'BHS',
      'BH' => 'BHR',
      'BD' => 'BGD',
      'BB' => 'BRB',
      'BY' => 'BLR',
      'BE' => 'BEL',
      'PW' => 'PLW',
      'BZ' => 'BLZ',
      'BJ' => 'BEN',
      'BM' => 'BMU',
      'BT' => 'BTN',
      'BO' => 'BOL',
      'BQ' => 'BES',
      'BA' => 'BIH',
      'BW' => 'BWA',
      'BV' => 'BVT',
      'BR' => 'BRA',
      'IO' => 'IOT',
      'VG' => 'VGB',
      'BN' => 'BRN',
      'BG' => 'BGR',
      'BF' => 'BFA',
      'BI' => 'BDI',
      'KH' => 'KHM',
      'CM' => 'CMR',
      'CA' => 'CAN',
      'CV' => 'CPV',
      'KY' => 'CYM',
      'CF' => 'CAF',
      'TD' => 'TCD',
      'CL' => 'CHL',
      'CN' => 'CHN',
      'CX' => 'CXR',
      'CC' => 'CCK',
      'CO' => 'COL',
      'KM' => 'COM',
      'CG' => 'COG',
      'CD' => 'COD',
      'CK' => 'COK',
      'CR' => 'CRI',
      'HR' => 'HRV',
      'CU' => 'CUB',
      'CW' => 'CUW',
      'CY' => 'CYP',
      'CZ' => 'CZE',
      'DK' => 'DNK',
      'DJ' => 'DJI',
      'DM' => 'DMA',
      'DO' => 'DOM',
      'EC' => 'ECU',
      'EG' => 'EGY',
      'SV' => 'SLV',
      'GQ' => 'GNQ',
      'ER' => 'ERI',
      'EE' => 'EST',
      'ET' => 'ETH',
      'FK' => 'FLK',
      'FO' => 'FRO',
      'FJ' => 'FJI',
      'FI' => 'FIN',
      'FR' => 'FRA',
      'GF' => 'GUF',
      'PF' => 'PYF',
      'TF' => 'ATF',
      'GA' => 'GAB',
      'GM' => 'GMB',
      'GE' => 'GEO',
      'DE' => 'DEU',
      'GH' => 'GHA',
      'GI' => 'GIB',
      'GR' => 'GRC',
      'GL' => 'GRL',
      'GD' => 'GRD',
      'GP' => 'GLP',
      'GT' => 'GTM',
      'GG' => 'GGY',
      'GN' => 'GIN',
      'GW' => 'GNB',
      'GY' => 'GUY',
      'HT' => 'HTI',
      'HM' => 'HMD',
      'HN' => 'HND',
      'HK' => 'HKG',
      'HU' => 'HUN',
      'IS' => 'ISL',
      'IN' => 'IND',
      'ID' => 'IDN',
      'IR' => 'RIN',
      'IQ' => 'IRQ',
      'IE' => 'IRL',
      'IM' => 'IMN',
      'IL' => 'ISR',
      'IT' => 'ITA',
      'CI' => 'CIV',
      'JM' => 'JAM',
      'JP' => 'JPN',
      'JE' => 'JEY',
      'JO' => 'JOR',
      'KZ' => 'KAZ',
      'KE' => 'KEN',
      'KI' => 'KIR',
      'KW' => 'KWT',
      'KG' => 'KGZ',
      'LA' => 'LAO',
      'LV' => 'LVA',
      'LB' => 'LBN',
      'LS' => 'LSO',
      'LR' => 'LBR',
      'LY' => 'LBY',
      'LI' => 'LIE',
      'LT' => 'LTU',
      'LU' => 'LUX',
      'MO' => 'MAC',
      'MK' => 'MKD',
      'MG' => 'MDG',
      'MW' => 'MWI',
      'MY' => 'MYS',
      'MV' => 'MDV',
      'ML' => 'MLI',
      'MT' => 'MLT',
      'MH' => 'MHL',
      'MQ' => 'MTQ',
      'MR' => 'MRT',
      'MU' => 'MUS',
      'YT' => 'MYT',
      'MX' => 'MEX',
      'FM' => 'FSM',
      'MD' => 'MDA',
      'MC' => 'MCO',
      'MN' => 'MNG',
      'ME' => 'MNE',
      'MS' => 'MSR',
      'MA' => 'MAR',
      'MZ' => 'MOZ',
      'MM' => 'MMR',
      'NA' => 'NAM',
      'NR' => 'NRU',
      'NP' => 'NPL',
      'NL' => 'NLD',
      'AN' => 'ANT',
      'NC' => 'NCL',
      'NZ' => 'NZL',
      'NI' => 'NIC',
      'NE' => 'NER',
      'NG' => 'NGA',
      'NU' => 'NIU',
      'NF' => 'NFK',
      'KP' => 'MNP',
      'NO' => 'NOR',
      'OM' => 'OMN',
      'PK' => 'PAK',
      'PS' => 'PSE',
      'PA' => 'PAN',
      'PG' => 'PNG',
      'PY' => 'PRY',
      'PE' => 'PER',
      'PH' => 'PHL',
      'PN' => 'PCN',
      'PL' => 'POL',
      'PT' => 'PRT',
      'QA' => 'QAT',
      'RE' => 'REU',
      'RO' => 'SHN',
      'RU' => 'RUS',
      'RW' => 'EWA',
      'BL' => 'BLM',
      'SH' => 'SHN',
      'KN' => 'KNA',
      'LC' => 'LCA',
      'MF' => 'MAF',
      'SX' => 'SXM',
      'PM' => 'SPM',
      'VC' => 'VCT',
      'SM' => 'SMR',
      'ST' => 'STP',
      'SA' => 'SAU',
      'SN' => 'SEN',
      'RS' => 'SRB',
      'SC' => 'SYC',
      'SL' => 'SLE',
      'SG' => 'SGP',
      'SK' => 'SVK',
      'SI' => 'SVN',
      'SB' => 'SLB',
      'SO' => 'SOM',
      'ZA' => 'ZAF',
      'GS' => 'SGS',
      'KR' => 'KOR',
      'SS' => 'SSD',
      'ES' => 'ESP',
      'LK' => 'LKA',
      'SD' => 'SDN',
      'SR' => 'SUR',
      'SJ' => 'SJM',
      'SZ' => 'SWZ',
      'SE' => 'SWE',
      'CH' => 'CHE',
      'SY' => 'SYR',
      'TW' => 'TWN',
      'TJ' => 'TJK',
      'TZ' => 'TZA',
      'TH' => 'THA',
      'TL' => 'TLS',
      'TG' => 'TGO',
      'TK' => 'TKL',
      'TO' => 'TON',
      'TT' => 'TTO',
      'TN' => 'TUN',
      'TR' => 'TUR',
      'TM' => 'TKM',
      'TC' => 'TCA',
      'TV' => 'TUV',
      'UG' => 'UGA',
      'UA' => 'UKR',
      'AE' => 'ARE',
      'GB' => 'GBR',
      'US' => 'USA',
      'UY' => 'URY',
      'UZ' => 'UZB',
      'VU' => 'VUT',
      'VA' => 'VAT',
      'VE' => 'VEN',
      'VN' => 'VNM',
      'WF' => 'WLF',
      'EH' => 'ESH',
      'WS' => 'WSM',
      'YE' => 'YEM',
      'ZM' => 'ZMB',
      'ZW' => 'ZWE',
    );

    // Check if country code exists
    if (isset($cc_three[$country_code]) && $cc_three[$country_code] != '') {
      $country_code = $cc_three[$country_code];
    }

    return $country_code;
  }
}
