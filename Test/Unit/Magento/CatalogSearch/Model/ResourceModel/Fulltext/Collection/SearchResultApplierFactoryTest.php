<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit\Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection;

use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection\SearchResultApplier;
use Magento\CatalogSearch\Model\ResourceModel\Fulltext\Collection\SearchResultApplierFactory;
use Magento\Framework\ObjectManagerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\RemoveSearch\Test\Unit\StubClassTrait;

class SearchResultApplierFactoryTest extends TestCase
{
    use StubClassTrait;

    public function testCreatePassesData(): void
    {
        $this->skipIfNotStub(SearchResultApplierFactory::class);

        $data = ['size' => 10, 'currentPage' => 2];
        $applier = new SearchResultApplier();
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->expects($this->once())
            ->method('create')
            ->with(SearchResultApplier::class, $data)
            ->willReturn($applier);

        $this->assertSame($applier, (new SearchResultApplierFactory($objectManager))->create($data));
    }
}
