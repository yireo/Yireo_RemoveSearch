<?php

declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Integration\Layout;

use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class LayoutTest extends TestCase
{
    public function testDefaultHandleRemovesLumaSearch(): void
    {
        $update = $this->loadHandles(['default']);

        $this->assertMatchesRegularExpression('/<referenceBlock name="top.search" remove="true"\s*\/>/', $update);
    }

    public function testHyvaHandleRemovesHyvaSearch(): void
    {
        $update = $this->loadHandles(['hyva_default']);

        $this->assertMatchesRegularExpression('/<referenceBlock name="header-search" remove="true"\s*\/>/', $update);
        $this->assertStringContainsString('Yireo_RemoveSearch::css/hyva-hide-search.css', $update);
    }

    public function testSearchResultHandleRemovesSearchEngineSuggestions(): void
    {
        $update = $this->loadHandles(['catalogsearch_result_index']);

        $this->assertMatchesRegularExpression('/<referenceBlock name="search_suggestions" remove="true"\s*\/>/', $update);
        $this->assertMatchesRegularExpression('/<referenceBlock name="search_recommendations" remove="true"\s*\/>/', $update);
    }

    public function testLumaPageHasNoSearchBlock(): void
    {
        $layout = Bootstrap::getObjectManager()->create(LayoutInterface::class);
        $layout->getUpdate()->addHandle('default');
        $layout->getUpdate()->load();
        $layout->generateXml();
        $layout->generateElements();

        $this->assertFalse($layout->getBlock('top.search'));
    }

    /**
     * @param string[] $handles
     */
    private function loadHandles(array $handles): string
    {
        $layout = Bootstrap::getObjectManager()->create(LayoutInterface::class);
        $update = $layout->getUpdate();
        $update->addHandle($handles);
        $update->load();

        return $update->asString();
    }
}
