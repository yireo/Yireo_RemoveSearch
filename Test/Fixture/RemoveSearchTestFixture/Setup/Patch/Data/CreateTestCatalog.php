<?php declare(strict_types=1);

namespace Yireo\RemoveSearchTestFixture\Setup\Patch\Data;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\State;
use InvalidArgumentException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\NonTransactionableInterface;
use Magento\Store\Model\StoreManagerInterface;

class CreateTestCatalog implements DataPatchInterface, NonTransactionableInterface
{
    private const CATEGORY_NAME = 'RS Category';

    private const PRODUCTS = [
        ['rs-product-1', 'RS Product 1', 10, Status::STATUS_ENABLED, Visibility::VISIBILITY_BOTH],
        ['rs-product-2', 'RS Product 2', 20, Status::STATUS_ENABLED, Visibility::VISIBILITY_BOTH],
        ['rs-product-3', 'RS Product 3', 30, Status::STATUS_ENABLED, Visibility::VISIBILITY_BOTH],
        ['rs-disabled', 'RS Disabled', 40, Status::STATUS_DISABLED, Visibility::VISIBILITY_BOTH],
        ['rs-not-visible', 'RS Not Visible', 50, Status::STATUS_ENABLED, Visibility::VISIBILITY_NOT_VISIBLE],
        ['rs-search-only', 'RS Search Only', 60, Status::STATUS_ENABLED, Visibility::VISIBILITY_IN_SEARCH],
    ];

    private const INDEXERS = [
        'catalog_category_product',
        'catalog_product_category',
        'catalog_product_attribute',
        'catalog_product_price',
        'cataloginventory_stock',
        'inventory',
    ];

    public function __construct(
        private readonly CategoryFactory $categoryFactory,
        private readonly CategoryResource $categoryResource,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        private readonly ProductFactory $productFactory,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly WriterInterface $configWriter,
        private readonly State $state,
        private readonly IndexerRegistry $indexerRegistry
    ) {
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }

    public function apply(): self
    {
        $this->configWriter->save('catalog/frontend/grid_per_page_values', '2,12,24,36');
        $this->configWriter->save('catalog/frontend/list_per_page_values', '2,5,10,15,20,25');

        $categoryId = $this->getCategoryId();
        $productIds = $this->state->emulateAreaCode(Area::AREA_ADMINHTML, function () use ($categoryId): array {
            $productIds = [];
            foreach (self::PRODUCTS as [$sku, $name, $price, $status, $visibility]) {
                $productIds[] = $this->createProduct($sku, $name, $price, $status, $visibility, $categoryId);
            }

            return $productIds;
        });

        $this->reindex($productIds);

        return $this;
    }

    /**
     * @param int[] $productIds
     */
    private function reindex(array $productIds): void
    {
        foreach (self::INDEXERS as $indexerId) {
            try {
                $this->indexerRegistry->get($indexerId)->reindexList($productIds);
            } catch (InvalidArgumentException $exception) {
                continue;
            }
        }
    }

    private function getCategoryId(): int
    {
        $storeGroupId = (string)$this->storeManager->getDefaultStoreView()->getStoreGroupId();
        $rootCategoryId = (int)$this->storeManager->getGroup($storeGroupId)->getRootCategoryId();
        $collection = $this->categoryCollectionFactory->create();
        $collection->addAttributeToFilter('name', self::CATEGORY_NAME);
        $collection->addFieldToFilter('parent_id', $rootCategoryId);
        if ($collection->getSize() > 0) {
            return (int)$collection->getFirstItem()->getId();
        }

        /** @var Category $parentCategory */
        $parentCategory = $this->categoryFactory->create();
        $this->categoryResource->load($parentCategory, $rootCategoryId);

        /** @var Category $category */
        $category = $this->categoryFactory->create();
        $category->setData([
            'name' => self::CATEGORY_NAME,
            'url_key' => 'rs-category',
            'parent_id' => $rootCategoryId,
            'path' => $parentCategory->getPath(),
            'is_active' => 1,
            'include_in_menu' => 1,
            'is_anchor' => 1,
            'available_sort_by' => ['position', 'name', 'price'],
            'default_sort_by' => 'position',
            'store_id' => 0,
            'display_mode' => Category::DM_PRODUCT,
        ]);
        $this->categoryResource->save($category);

        return (int)$category->getId();
    }

    private function createProduct(
        string $sku,
        string $name,
        int $price,
        int $status,
        int $visibility,
        int $categoryId
    ): int {
        try {
            return (int)$this->productRepository->get($sku)->getId();
        } catch (NoSuchEntityException $exception) {
        }

        $product = $this->productFactory->create();
        $product->setSku($sku);
        $product->setName($name);
        $product->setPrice($price);
        $product->setStatus($status);
        $product->setVisibility($visibility);
        $product->setTypeId(Type::TYPE_SIMPLE);
        $product->setAttributeSetId(4);
        $product->setWebsiteIds([(int)$this->storeManager->getDefaultStoreView()->getWebsiteId()]);
        $product->setUrlKey($sku);
        $product->setCategoryIds([$categoryId]);
        $product->setData('stock_data', ['qty' => 100, 'is_in_stock' => 1, 'use_config_manage_stock' => 1]);
        return (int)$this->productRepository->save($product)->getId();
    }
}
