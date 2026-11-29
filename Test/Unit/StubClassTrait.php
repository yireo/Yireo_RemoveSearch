<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit;

use ReflectionClass;

trait StubClassTrait
{
    private function skipIfNotStub(string $className): void
    {
        $fileName = (string)(new ReflectionClass($className))->getFileName();
        if (str_contains($fileName, '/magento/module-')) {
            $this->markTestSkipped($className . ' is loaded from the core module instead of the stub');
        }
    }
}
