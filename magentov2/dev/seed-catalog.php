<?php
/**
 * Seeds the local Magento dev shop with a category and an in-stock simple product,
 * so checkout can be tested right away. Safe to re-run: existing data is updated, not duplicated.
 *
 * Run through `make magentov2-seed` (runs inside the php container).
 */

use Magento\Catalog\Api\CategoryLinkManagementInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\Data\ProductInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\State;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\InventoryApi\Api\Data\SourceItemInterface;
use Magento\InventoryApi\Api\Data\SourceItemInterfaceFactory;
use Magento\InventoryApi\Api\SourceItemsSaveInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

const CATEGORY_NAME = 'Indodana Test';
const CATEGORY_URL_KEY = 'indodana-test';
const PRODUCT_SKU = 'indodana-test-product';
const PRODUCT_NAME = 'Indodana Test Product';
const PRODUCT_PRICE = 500000; // IDR
const PRODUCT_QTY = 1000;

require '/var/www/html/app/bootstrap.php';

$objectManager = Bootstrap::create(BP, $_SERVER)->getObjectManager();
$objectManager->get(State::class)->setAreaCode('adminhtml');
$storeManager = $objectManager->get(StoreManagerInterface::class);
$storeManager->setCurrentStore(Store::DEFAULT_STORE_ID);

$rootCategoryId = (int) $storeManager->getStore(1)->getRootCategoryId();

// Category, shown in the storefront menu
$category = $objectManager->get(CategoryCollectionFactory::class)->create()
  ->addAttributeToFilter('url_key', CATEGORY_URL_KEY)
  ->addAttributeToFilter('parent_id', $rootCategoryId)
  ->getFirstItem();

if (!$category->getId()) {
  $category = $objectManager->get(CategoryFactory::class)->create();
  $category->setName(CATEGORY_NAME)
    ->setUrlKey(CATEGORY_URL_KEY)
    ->setParentId($rootCategoryId)
    ->setIsActive(true)
    ->setIncludeInMenu(true)
    ->setIsAnchor(true);
  $category = $objectManager->get(CategoryRepositoryInterface::class)->save($category);
  echo "Created category '" . CATEGORY_NAME . "' (id {$category->getId()})\n";
} else {
  echo "Category '" . CATEGORY_NAME . "' exists (id {$category->getId()})\n";
}

// Simple product (needs shipping, so the shipping fee is part of the Indodana checkout)
$productRepository = $objectManager->get(ProductRepositoryInterface::class);
try {
  $product = $productRepository->get(PRODUCT_SKU, true, Store::DEFAULT_STORE_ID);
  echo "Product '" . PRODUCT_SKU . "' exists, refreshing it\n";
} catch (NoSuchEntityException $e) {
  $product = $objectManager->get(ProductInterfaceFactory::class)->create();
  $product->setSku(PRODUCT_SKU)->setAttributeSetId(4)->setTypeId(Type::TYPE_SIMPLE);
  echo "Creating product '" . PRODUCT_SKU . "'\n";
}

$product->setName(PRODUCT_NAME)
  ->setUrlKey(CATEGORY_URL_KEY . '-product')
  ->setPrice(PRODUCT_PRICE)
  ->setWeight(1)
  ->setStatus(Status::STATUS_ENABLED)
  ->setVisibility(Visibility::VISIBILITY_BOTH)
  ->setWebsiteIds([1])
  ->setStockData([
    'use_config_manage_stock' => 1,
    'qty' => PRODUCT_QTY,
    'is_in_stock' => 1,
  ]);
$product = $productRepository->save($product);

// MSI keeps its own stock per source; make sure the default source has stock too
$sourceItem = $objectManager->get(SourceItemInterfaceFactory::class)->create();
// MSI setters return void, so they cannot be chained
$sourceItem->setSourceCode('default');
$sourceItem->setSku(PRODUCT_SKU);
$sourceItem->setQuantity(PRODUCT_QTY);
$sourceItem->setStatus(SourceItemInterface::STATUS_IN_STOCK);
$objectManager->get(SourceItemsSaveInterface::class)->execute([$sourceItem]);

$objectManager->get(CategoryLinkManagementInterface::class)
  ->assignProductToCategories(PRODUCT_SKU, [$category->getId()]);

echo "Product '" . PRODUCT_NAME . "' ready: IDR " . number_format(PRODUCT_PRICE) . ", qty " . PRODUCT_QTY . "\n";
