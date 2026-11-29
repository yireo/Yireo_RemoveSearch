<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit\Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection;

use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection\SearchResultApplier;
use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection\SearchResultApplierInterface;
use Magento\Framework\Api\Search\Document;
use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DB\Select;
use Magento\Framework\DB\Sql\Expression;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\RemoveSearch\Test\Unit\StubClassTrait;

class SearchResultApplierTest extends TestCase
{
    use StubClassTrait;

    protected function setUp(): void
    {
        $this->skipIfNotStub(SearchResultApplier::class);
    }

    public function testWithoutCollectionDoesNothing(): void
    {
        $applier = new SearchResultApplier();

        $this->assertInstanceOf(SearchResultApplierInterface::class, $applier);
        $this->assertNull($applier->apply());
    }

    public function testWithoutSearchResultMatchesNothing(): void
    {
        $select = $this->createSelect();
        $select->expects($this->once())->method('where')->with('NULL');
        $select->expects($this->never())->method('order');

        (new SearchResultApplier($this->createCollection($select)))->apply();
    }

    public function testWithoutValidIdsMatchesNothing(): void
    {
        $select = $this->createSelect();
        $select->expects($this->once())->method('where')->with('NULL');
        $select->expects($this->never())->method('order');

        (new SearchResultApplier($this->createCollection($select), $this->createSearchResult(['0', '-3', 'foo'])))
            ->apply();
    }

    public function testRestrictsAndOrdersByIds(): void
    {
        $select = $this->createSelect();
        $select->expects($this->once())->method('where')->with('e.entity_id IN (?)', [5, 2, 9]);
        $select->expects($this->once())->method('reset')->with(Select::ORDER);
        $select->expects($this->once())->method('order')->with($this->callback(
            fn ($expression) => $expression instanceof Expression
                && (string)$expression === 'FIELD(e.entity_id, 5,2,9)'
        ));

        $searchResult = $this->createSearchResult(['5', '0', '2 OR 1=1', '9']);
        (new SearchResultApplier($this->createCollection($select), $searchResult))->apply();
    }

    private function createSelect(): Select&MockObject
    {
        $select = $this->createMock(Select::class);
        $select->method('where')->willReturnSelf();
        $select->method('reset')->willReturnSelf();
        $select->method('order')->willReturnSelf();

        return $select;
    }

    private function createCollection(Select $select): AbstractDb&MockObject
    {
        $collection = $this->createMock(AbstractDb::class);
        $collection->method('getSelect')->willReturn($select);

        return $collection;
    }

    /**
     * @param string[] $ids
     */
    private function createSearchResult(array $ids): SearchResultInterface&MockObject
    {
        $documents = [];
        foreach ($ids as $id) {
            $documents[] = new Document(['id' => $id]);
        }

        $searchResult = $this->createMock(SearchResultInterface::class);
        $searchResult->method('getItems')->willReturn($documents);

        return $searchResult;
    }
}
