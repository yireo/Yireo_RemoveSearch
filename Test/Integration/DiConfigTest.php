<?php

declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Integration;

use Magento\CatalogSearch\Model\Search\RequestGenerator;
use Magento\CatalogSearch\Model\Search\RequestGenerator\GeneratorResolver;
use Magento\Framework\App\Area;
use Magento\Framework\ObjectManager\Config\Reader\Dom;
use Magento\Framework\ObjectManager\ConfigInterface;
use Magento\Search\Api\SearchInterface;
use Magento\Search\Model\SearchEngine\ValidatorInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\RemoveSearch\Model\RepositorySearch;

class DiConfigTest extends TestCase
{
    public function testSearchInterfacePreference(): void
    {
        $this->assertInstanceOf(
            RepositorySearch::class,
            Bootstrap::getObjectManager()->create(SearchInterface::class)
        );
    }

    public function testSearchEngineValidatorPreference(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->assertNotEmpty($objectManager->get(ConfigInterface::class)->getPreference(ValidatorInterface::class));

        $validator = $objectManager->create(ValidatorInterface::class);
        $this->assertInstanceOf(ValidatorInterface::class, $validator);
    }

    public function testGeneratorResolverReturnsRequestGenerator(): void
    {
        $generator = Bootstrap::getObjectManager()->create(GeneratorResolver::class)->getGeneratorForType('select');
        $this->assertInstanceOf(RequestGenerator::class, $generator);
    }

    public function testGraphQlProductFilterProcessorHasWebsiteFilter(): void
    {
        $diConfig = Bootstrap::getObjectManager()->get(Dom::class)->read(Area::AREA_GRAPHQL);
        $virtualType = 'Magento\Catalog\Model\Api\SearchCriteria\CollectionProcessor\ProductFilterProcessor';

        $this->assertArrayHasKey($virtualType, $diConfig);
        $arguments = (string)json_encode($diConfig[$virtualType]['arguments'] ?? []);
        $this->assertStringContainsString('website_id', $arguments);
        $this->assertStringContainsString('ProductWebsiteFilter', $arguments);
    }
}
