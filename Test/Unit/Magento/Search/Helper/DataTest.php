<?php declare(strict_types=1);

namespace Yireo\RemoveSearch\Test\Unit\Magento\Search\Helper;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Escaper;
use Magento\Framework\UrlInterface;
use Magento\Search\Helper\Data;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\RemoveSearch\Test\Unit\StubClassTrait;

class DataTest extends TestCase
{
    use StubClassTrait;

    private RequestInterface&MockObject $request;
    private UrlInterface&MockObject $urlBuilder;
    private ScopeConfigInterface&MockObject $scopeConfig;

    protected function setUp(): void
    {
        $this->skipIfNotStub(Data::class);

        $this->request = $this->createMock(RequestInterface::class);
        $this->urlBuilder = $this->createMock(UrlInterface::class);
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);
    }

    public function testMinQueryLengthIsZero(): void
    {
        $this->assertSame(0, $this->createHelper()->getMinQueryLength());
    }

    public function testMaxQueryLengthFromConfig(): void
    {
        $this->scopeConfig->method('getValue')->with('catalog/search/max_query_length')->willReturn('42');

        $this->assertSame(42, $this->createHelper()->getMaxQueryLength());
    }

    public function testMaxQueryLengthFallsBackToDefault(): void
    {
        $this->scopeConfig->method('getValue')->willReturnOnConsecutiveCalls(null, '0', '-5');

        $helper = $this->createHelper();
        $this->assertSame(128, $helper->getMaxQueryLength());
        $this->assertSame(128, $helper->getMaxQueryLength());
        $this->assertSame(128, $helper->getMaxQueryLength());
    }

    public function testIsMinQueryLengthWithEmptyQuery(): void
    {
        $this->request->method('getParam')->with('q')->willReturnOnConsecutiveCalls(null, " \t\n", 'foo');

        $helper = $this->createHelper();
        $this->assertTrue($helper->isMinQueryLength());
        $this->assertTrue($helper->isMinQueryLength());
        $this->assertFalse($helper->isMinQueryLength());
    }

    public function testEscapedQueryTextIsTrimmedAndEscaped(): void
    {
        $this->request->method('getParam')->with('q')->willReturn('  <b>foo</b>  ');

        $this->assertSame('&lt;b&gt;foo&lt;/b&gt;', $this->createHelper()->getEscapedQueryText());
    }

    public function testNoteMessages(): void
    {
        $helper = $this->createHelper();
        $this->assertSame([], $helper->getNoteMessages());

        $this->assertSame($helper, $helper->addNoteMessage('foo'));
        $helper->addNoteMessage('bar');
        $this->assertSame(['foo', 'bar'], $helper->getNoteMessages());

        $this->assertSame($helper, $helper->setNoteMessages(['baz']));
        $this->assertSame(['baz'], $helper->getNoteMessages());
        $this->assertSame($helper, $helper->checkNotes());
    }

    public function testQueryParamName(): void
    {
        $this->assertSame('q', $this->createHelper()->getQueryParamName());
    }

    public function testResultUrl(): void
    {
        $this->request->method('isSecure')->willReturn(true);
        $this->urlBuilder->expects($this->once())
            ->method('getUrl')
            ->with('catalogsearch/result', ['_query' => ['q' => 'foo'], '_secure' => true])
            ->willReturn('https://example.com/catalogsearch/result/?q=foo');

        $this->assertSame('https://example.com/catalogsearch/result/?q=foo', $this->createHelper()->getResultUrl('foo'));
    }

    public function testSuggestAndSearchTermUrls(): void
    {
        $this->request->method('isSecure')->willReturn(false);
        $this->urlBuilder->method('getUrl')->willReturnMap([
            ['search/ajax/suggest', ['_secure' => false], 'suggest-url'],
            ['search/term/popular', [], 'popular-url'],
        ]);

        $helper = $this->createHelper();
        $this->assertSame('suggest-url', $helper->getSuggestUrl());
        $this->assertSame('popular-url', $helper->getSearchTermUrl());
    }

    private function createHelper(): Data
    {
        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($this->request);
        $context->method('getUrlBuilder')->willReturn($this->urlBuilder);
        $context->method('getScopeConfig')->willReturn($this->scopeConfig);

        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(
            fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES)
        );

        return new Data($context, $escaper);
    }
}
