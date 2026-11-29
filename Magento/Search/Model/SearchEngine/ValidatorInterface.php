<?php declare(strict_types=1);

namespace Magento\Search\Model\SearchEngine;

interface ValidatorInterface
{
    /**
     * @return string[]
     */
    public function validate(): array;
}
