<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit\Magento\Search\Setup;

use Magento\Search\Setup\CompositeInstallConfig;
use PHPUnit\Framework\TestCase;
use Yireo\RemoveSearch\Test\Unit\StubClassTrait;

class CompositeInstallConfigTest extends TestCase
{
    use StubClassTrait;

    public function testConfigureAcceptsAnySearchConfig(): void
    {
        $this->skipIfNotStub(CompositeInstallConfig::class);

        $installConfig = new CompositeInstallConfig();
        $this->assertNull($installConfig->configure());
        $this->assertNull($installConfig->configure(['search-engine' => 'opensearch']));
    }
}
