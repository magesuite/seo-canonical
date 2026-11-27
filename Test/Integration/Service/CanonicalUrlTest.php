<?php

declare(strict_types=1);

namespace MageSuite\SeoCanonical\Test\Service;

use Magento\TestFramework\Fixture\AppArea; // phpcs:ignore
use Magento\TestFramework\Fixture\AppIsolation; // phpcs:ignore
use Magento\TestFramework\Fixture\Config; // phpcs:ignore
use Magento\TestFramework\Fixture\DbIsolation; // phpcs:ignore

class CanonicalUrlTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\TestFramework\ObjectManager $objectManager = null;
    protected ?\MageSuite\SeoCanonical\Service\CanonicalUrl $canonicalUrl = null;
    protected ?\PHPUnit\Framework\MockObject\MockObject $urlBuilderStub = null;
    protected ?\PHPUnit\Framework\MockObject\MockObject $requestStub = null;
    protected ?\PHPUnit\Framework\MockObject\MockObject $categoryHelperStub = null;

    public function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\ObjectManager::getInstance();

        $this->requestStub = $this
            ->getMockBuilder(\Magento\Framework\App\Request\Http::class)
            ->disableOriginalConstructor()
            ->getMock();
        $this->urlBuilderStub = $this->getMockBuilder(\Magento\Framework\UrlInterface::class)->getMock();
        $this->categoryHelperStub = $this
            ->getMockBuilder(\Magento\Catalog\Helper\Category::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->canonicalUrl = new \MageSuite\SeoCanonical\Service\CanonicalUrl(
            $this->requestStub,
            $this->objectManager->get(\MageSuite\SeoCanonical\Helper\Configuration::class),
            $this->urlBuilderStub,
            $this->categoryHelperStub
        );
    }

    #[AppArea('frontend')]
    #[DbIsolation(true)]
    #[AppIsolation(true)]
    #[Config('seo/canonical/canonical_tag_enabled', 1, 'store', 'default')]
    public function testItReturnsCanonicalUrl(): void
    {
        $this->itReturnsCanonicalUrl();
        $this->itStripGetParamsFromCanonical();
        $this->itRemovesSlashFromCanonicalUrl();
        $this->itDoesntReturnCanonicalUrlOnCategory();
    }

    protected function itReturnsCanonicalUrl(): void
    {
        $this->urlBuilderStub->method('getUrl')->willReturn('home');

        $this->assertEquals('home', $this->canonicalUrl->getCanonicalUrlForOtherPages());
    }

    protected function itStripGetParamsFromCanonical(): void
    {
        $this->urlBuilderStub->method('getUrl')->willReturn('home?a=b&test=true');

        $this->assertEquals('home', $this->canonicalUrl->getCanonicalUrlForOtherPages());
    }

    protected function itRemovesSlashFromCanonicalUrl(): void
    {
        $this->urlBuilderStub->method('getUrl')->willReturn('home/');

        $this->assertEquals('home', $this->canonicalUrl->getCanonicalUrlForOtherPages());

        $this->urlBuilderStub->method('getUrl')->willReturn('home/?a=b&test=true');

        $this->assertEquals('home', $this->canonicalUrl->getCanonicalUrlForOtherPages());
    }

    protected function itDoesntReturnCanonicalUrlOnCategory(): void
    {
        $this->urlBuilderStub->method('getUrl')->willReturn('home');
        $this->requestStub->method('getFullActionName')->willReturn('catalog_category_view');

        $this->assertEquals(null, $this->canonicalUrl->getCanonicalUrlForOtherPages());
    }

    #[AppArea('frontend')]
    #[AppIsolation(true)]
    #[DbIsolation(true)]
    #[Config('seo/canonical/canonical_tag_enabled', 0, 'store', 'default')]
    public function testItDontReturnsCanonicalUrl(): void
    {
        $this->urlBuilderStub->method('getUrl')->willReturn('home');
        $this->assertEquals(null, $this->canonicalUrl->getCanonicalUrlForOtherPages());
    }

    #[AppArea('frontend')]
    #[Config('seo/canonical/canonical_tag_enabled', 1, 'store', 'default')]
    #[Config('seo/canonical/remove_trailing_slash', 1)]
    public function testItRemovesTrailingSlashFromHomepageWithStorePathWhenEnabled(): void
    {
        $this->urlBuilderStub->method('getUrl')->willReturn('https://example.com/de-de/');
        $this->assertEquals('https://example.com/de-de', $this->canonicalUrl->getCanonicalUrlForOtherPages());
    }

    #[AppArea('frontend')]
    #[Config('seo/canonical/canonical_tag_enabled', 1, 'store', 'default')]
    #[Config('seo/canonical/remove_trailing_slash', 0)]
    public function testItPreservesTrailingSlashOnHomepageWhenDisabled(): void
    {
        $this->urlBuilderStub->method('getUrl')->willReturn('https://example.com/de-de/');
        $this->assertEquals('https://example.com/de-de/', $this->canonicalUrl->getCanonicalUrlForOtherPages());
    }

    #[AppArea('frontend')]
    #[Config('seo/canonical/canonical_tag_enabled', 1, 'store', 'default')]
    public function testItDoesNotReturnCanonicalUrlOnNoRoutePage(): void
    {
        $this->urlBuilderStub->method('getUrl')->willReturn('https://example.com/cms/noroute/index');
        $this->requestStub->method('getFullActionName')->willReturn('cms_noroute_index');

        $this->assertNull($this->canonicalUrl->getCanonicalUrlForOtherPages());
    }

}
