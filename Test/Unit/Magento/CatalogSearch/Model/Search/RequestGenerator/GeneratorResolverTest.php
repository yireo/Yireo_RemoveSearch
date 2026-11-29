<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit\Magento\CatalogSearch\Model\Search\RequestGenerator;

use Magento\CatalogSearch\Model\Search\RequestGenerator;
use Magento\CatalogSearch\Model\Search\RequestGenerator\GeneratorResolver;
use Magento\Framework\ObjectManagerInterface;
use PHPUnit\Framework\TestCase;
use Yireo\RemoveSearch\Test\Unit\StubClassTrait;

class GeneratorResolverTest extends TestCase
{
    use StubClassTrait;

    public function testReturnsGenericGeneratorForAnyType(): void
    {
        $this->skipIfNotStub(GeneratorResolver::class);

        $requestGenerator = $this->createMock(RequestGenerator::class);
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->expects($this->exactly(2))
            ->method('create')
            ->with(RequestGenerator::class)
            ->willReturn($requestGenerator);

        $resolver = new GeneratorResolver($objectManager);
        $this->assertSame($requestGenerator, $resolver->getGeneratorForType('select'));
        $this->assertSame($requestGenerator, $resolver->getGeneratorForType('decimal'));
    }
}
