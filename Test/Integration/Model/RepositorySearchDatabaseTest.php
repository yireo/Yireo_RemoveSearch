<?php

declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Integration\Model;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\Api\Filter;
use Magento\Framework\Api\Search\FilterGroup;
use Magento\Framework\Api\Search\SearchCriteria;
use Magento\Framework\Api\SortOrder;
use Magento\Indexer\Test\Fixture\ScheduleMode;
use Magento\Search\Api\SearchInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[
    AppArea('frontend'),
    DbIsolation(false),
    DataFixture(ScheduleMode::class, ['indexer' => 'catalogsearch_fulltext']),
    DataFixture(ProductFixture::class, ['sku' => 'rsdb-visible', 'name' => 'RSDB Visible'], 'visible'),
    DataFixture(
        ProductFixture::class,
        ['sku' => 'rsdb-disabled', 'name' => 'RSDB Disabled', 'status' => Status::STATUS_DISABLED],
        'disabled'
    ),
    DataFixture(
        ProductFixture::class,
        ['sku' => 'rsdb-invisible', 'name' => 'RSDB Invisible', 'visibility' => Visibility::VISIBILITY_NOT_VISIBLE],
        'invisible'
    ),
    DataFixture(
        ProductFixture::class,
        ['sku' => 'rsdb-catalog', 'name' => 'RSDB Catalog', 'visibility' => Visibility::VISIBILITY_IN_CATALOG],
        'catalog'
    ),
    DataFixture(
        ProductFixture::class,
        ['sku' => 'rsdb-search', 'name' => 'RSDB Search', 'visibility' => Visibility::VISIBILITY_IN_SEARCH],
        'search'
    ),
    DataFixture(
        ProductFixture::class,
        ['sku' => 'rsdb-no-website', 'name' => 'RSDB No Website', 'website_ids' => []],
        'no_website'
    ),
]
class RepositorySearchDatabaseTest extends TestCase
{
    public function testSearchOnlyReturnsEnabledSearchableProductsOfCurrentWebsite(): void
    {
        $result = $this->search('search_term', 'RSDB', 'eq', 'quick_search_container');

        $this->assertEqualsCanonicalizing($this->getIds(['visible', 'search']), $result);
    }

    public function testCatalogOnlyReturnsEnabledCatalogProductsOfCurrentWebsite(): void
    {
        $result = $this->search('sku', 'rsdb-%', 'like', 'catalog_view_container');

        $this->assertEqualsCanonicalizing($this->getIds(['visible', 'catalog']), $result);
    }

    public function testSearchTermWildcardsAreLiteral(): void
    {
        $this->assertSame([], $this->search('search_term', '%', 'eq', 'quick_search_container'));
        $this->assertSame([], $this->search('search_term', 'RSDB_', 'eq', 'quick_search_container'));
    }

    public function testPaginationUsesZeroBasedCurrentPage(): void
    {
        $sortOrder = Bootstrap::getObjectManager()->create(SortOrder::class);
        $sortOrder->setField('name');
        $sortOrder->setDirection(SortOrder::SORT_ASC);

        $firstPage = $this->search('search_term', 'RSDB', 'eq', 'quick_search_container', 1, 0, [$sortOrder]);
        $secondPage = $this->search('search_term', 'RSDB', 'eq', 'quick_search_container', 1, 1, [$sortOrder]);

        $this->assertSame($this->getIds(['search']), $firstPage);
        $this->assertSame($this->getIds(['visible']), $secondPage);
    }

    /**
     * @param SortOrder[] $sortOrders
     * @return int[]
     */
    private function search(
        string $field,
        string $value,
        string $condition,
        string $requestName,
        int $pageSize = 0,
        int $currentPage = 0,
        array $sortOrders = []
    ): array {
        $objectManager = Bootstrap::getObjectManager();
        $filter = $objectManager->create(Filter::class);
        $filter->setField($field)->setValue($value)->setConditionType($condition);
        $filterGroup = $objectManager->create(FilterGroup::class);
        $filterGroup->setFilters([$filter]);

        $searchCriteria = $objectManager->create(SearchCriteria::class);
        $searchCriteria->setRequestName($requestName);
        $searchCriteria->setFilterGroups([$filterGroup]);
        $searchCriteria->setPageSize($pageSize);
        $searchCriteria->setCurrentPage($currentPage);
        $searchCriteria->setSortOrders($sortOrders);

        $ids = [];
        foreach ($objectManager->create(SearchInterface::class)->search($searchCriteria)->getItems() as $item) {
            $ids[] = (int)$item->getId();
        }

        return $ids;
    }

    /**
     * @param string[] $names
     * @return int[]
     */
    private function getIds(array $names): array
    {
        $fixtures = DataFixtureStorageManager::getStorage();

        return array_map(fn (string $name) => (int)$fixtures->get($name)->getId(), $names);
    }
}
