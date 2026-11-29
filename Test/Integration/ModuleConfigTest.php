<?php

declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Integration;

use Magento\Framework\Module\ModuleListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ModuleConfigTest extends TestCase
{
    public function testModuleIsEnabledWithSequence(): void
    {
        $module = Bootstrap::getObjectManager()->get(ModuleListInterface::class)->getOne('Yireo_RemoveSearch');
        $this->assertNotNull($module, 'Module Yireo_RemoveSearch is not enabled');

        foreach (['Magento_Catalog', 'Magento_Eav', 'Magento_Store', 'Magento_Webapi'] as $dependency) {
            $this->assertContains($dependency, $module['sequence']);
        }
    }
}
