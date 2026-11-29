<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit\Magento\Search\Model\SearchEngine;

use Magento\Search\Model\SearchEngine\Validator;
use Magento\Search\Model\SearchEngine\ValidatorInterface;
use PHPUnit\Framework\TestCase;
use Yireo\RemoveSearch\Test\Unit\StubClassTrait;

class ValidatorTest extends TestCase
{
    use StubClassTrait;

    public function testValidateReturnsNoErrors(): void
    {
        $this->skipIfNotStub(Validator::class);

        $validator = new Validator();
        $this->assertInstanceOf(ValidatorInterface::class, $validator);
        $this->assertSame([], $validator->validate());
    }
}
