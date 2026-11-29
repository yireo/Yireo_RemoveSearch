<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit\Magento\CatalogSearch\Model\Search;

use Magento\CatalogSearch\Model\Search\RequestGenerator;
use PHPUnit\Framework\TestCase;
use Yireo\RemoveSearch\Test\Unit\StubClassTrait;

class RequestGeneratorTest extends TestCase
{
    use StubClassTrait;

    public function testGeneratesNoRequests(): void
    {
        $this->skipIfNotStub(RequestGenerator::class);

        $requestGenerator = new RequestGenerator();
        $this->assertSame([], $requestGenerator->generate());
        $this->assertSame([], $requestGenerator->getAggregationData());
        $this->assertSame([], $requestGenerator->getAggregationData('foo', 'foo_bucket'));
        $this->assertSame([], $requestGenerator->getFilterData());
        $this->assertSame([], $requestGenerator->getFilterData('foo', 'foo_filter'));
    }

    public function testSuffixConstants(): void
    {
        $this->assertSame('_filter', RequestGenerator::FILTER_SUFFIX);
        $this->assertSame('_bucket', RequestGenerator::BUCKET_SUFFIX);
    }
}
