<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionCart\Test\Unit\Plugin\Weee\Block\Item\Price;

use Infrangible\CatalogProductOptionCart\Model\CartPage;
use Infrangible\CatalogProductOptionCart\Model\OptionRows;
use Infrangible\CatalogProductOptionCart\Plugin\Weee\Block\Item\Price\Renderer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Model\Quote\Item;
use Magento\Weee\Block\Item\Price\Renderer as PriceRenderer;
use PHPUnit\Framework\TestCase;

/**
 * Tests the prices of the items without options.
 */
class RendererTest extends TestCase
{
    /**
     * The prices on the cart page are reduced by the matching price of the options.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testCartPage(): void
    {
        $plugin = $this->createPlugin(true);
        $block = $this->createBlock(
            [
                'options_price'              => '1',
                'options_price_incl_tax'     => '2',
                'row_options_price'          => '3',
                'row_options_price_incl_tax' => '4'
            ]
        );

        $this->assertSame(9.0, $plugin->afterGetUnitDisplayPriceExclTax($block, 10.0));
        $this->assertSame(8.0, $plugin->afterGetUnitDisplayPriceInclTax($block, '10.0000'));
        $this->assertSame(7.0, $plugin->afterGetRowDisplayPriceExclTax($block, 10.0));
        $this->assertSame(6.0, $plugin->afterGetRowDisplayPriceInclTax($block, 10.0));
        $this->assertNull($plugin->afterGetRowDisplayPriceInclTax($block, null));
    }

    /**
     * The prices with and without tax are corrected for options with another tax rate.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testTaxDifference(): void
    {
        $plugin = $this->createPlugin(true, [0.5, -1.0]);
        $block = $this->createBlock(['options_price' => '1', 'row_options_price_incl_tax' => '4']);

        $this->assertSame(8.5, $plugin->afterGetUnitDisplayPriceExclTax($block, 10.0));
        $this->assertSame(7.0, $plugin->afterGetRowDisplayPriceInclTax($block, 10.0));
    }

    /**
     * Other pages and items without options keep their prices.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testUnchangedPrices(): void
    {
        $this->assertSame(
            '10.0000',
            $this->createPlugin(false)->afterGetUnitDisplayPriceExclTax(
                $this->createBlock(['options_price' => '1']),
                '10.0000'
            )
        );
        $this->assertSame(
            10.0,
            $this->createPlugin(true)->afterGetUnitDisplayPriceExclTax($this->createBlock([]), 10.0)
        );
    }

    /**
     * Creates the plugin.
     *
     * @param bool $isCartPage
     * @param float[] $taxDifference
     * @phpstan-param array{0: float, 1: float} $taxDifference
     *
     * @return Renderer
     */
    private function createPlugin(bool $isCartPage, array $taxDifference = [0.0, 0.0]): Renderer
    {
        $cartPage = $this->createStub(CartPage::class);
        $cartPage->method('isRendered')->willReturn($isCartPage);

        $optionRows = $this->createStub(OptionRows::class);
        $optionRows->method('getTaxDifference')->willReturn($taxDifference);

        return new Renderer($cartPage, $optionRows);
    }

    /**
     * Creates the block of an item.
     *
     * @param array $itemData
     * @phpstan-param array<string, string> $itemData
     *
     * @return PriceRenderer
     */
    private function createBlock(array $itemData): PriceRenderer
    {
        $item = $this->createStub(Item::class);
        $item->method('getData')->willReturnCallback(fn (string $key): ?string => $itemData[$key] ?? null);

        $block = $this->createStub(PriceRenderer::class);
        $block->method('getItem')->willReturn($item);
        $block->method('getLayout')->willReturn($this->createStub(LayoutInterface::class));

        return $block;
    }
}
