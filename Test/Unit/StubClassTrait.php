<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit;

use ReflectionClass;

trait StubClassTrait
{
    private function skipIfNotStub(string $className): void
    {
        $fileName = (string)realpath((string)(new ReflectionClass($className))->getFileName());
        if (!str_starts_with($fileName, (string)realpath(dirname(__DIR__, 2)) . '/')) {
            $this->markTestSkipped($className . ' is loaded from the core module instead of the stub');
        }
    }
}
