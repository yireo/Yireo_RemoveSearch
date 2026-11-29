<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit\Magento\Search\Model\Search;

use Magento\Search\Model\Search\PageSizeProvider;
use PHPUnit\Framework\TestCase;
use Yireo\RemoveSearch\Test\Unit\StubClassTrait;

class PageSizeProviderTest extends TestCase
{
    use StubClassTrait;

    public function testGetMaxPageSize(): void
    {
        $this->skipIfNotStub(PageSizeProvider::class);

        $this->assertSame(10000, (new PageSizeProvider())->getMaxPageSize());
    }
}
