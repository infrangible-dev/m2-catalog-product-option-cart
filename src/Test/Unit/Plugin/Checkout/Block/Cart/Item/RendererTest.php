<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionCart\Test\Unit\Plugin\Checkout\Block\Cart\Item;

use Infrangible\CatalogProductOptionCart\Block\Cart\Item\Options;
use Infrangible\CatalogProductOptionCart\Model\CartPage;
use Infrangible\CatalogProductOptionCart\Model\OptionRows;
use Infrangible\CatalogProductOptionCart\Plugin\Checkout\Block\Cart\Item\Renderer;
use Infrangible\Core\Helper\Block;
use Magento\Checkout\Block\Cart\Item\Renderer as ItemRenderer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Model\Quote\Item;
use PHPUnit\Framework\TestCase;

/**
 * Tests the changes of the cart items.
 */
class RendererTest extends TestCase
{
    /**
     * On the cart page, the options are moved to the rows before the actions.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testCartPage(): void
    {
        $item = $this->createStub(Item::class);
        $block = $this->createBlock($item);

        $optionRows = $this->createMock(OptionRows::class);
        $optionRows->expects($this->once())->method('removeFromList')->with($item, [['label' => 'A']])->willReturn([]);

        $blockHelper = $this->createMock(Block::class);
        $blockHelper->expects($this->once())
            ->method('renderChildBlock')
            ->with($block, Options::class, ['item' => $item, 'action_html' => 'actions'])
            ->willReturn('rows and actions');

        $plugin = new Renderer($this->createCartPage(true), $optionRows, $blockHelper);

        $this->assertSame([], $plugin->afterGetOptionList($block, [['label' => 'A']]));
        $this->assertSame('rows and actions', $plugin->afterGetActions($block, 'actions', $item));
    }

    /**
     * Other pages are not changed.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testOtherPages(): void
    {
        $item = $this->createStub(Item::class);
        $block = $this->createBlock($item);

        $optionRows = $this->createMock(OptionRows::class);
        $optionRows->expects($this->never())->method('removeFromList');

        $plugin = new Renderer($this->createCartPage(false), $optionRows, $this->createStub(Block::class));

        $this->assertSame([['label' => 'A']], $plugin->afterGetOptionList($block, [['label' => 'A']]));
        $this->assertSame('actions', $plugin->afterGetActions($block, 'actions', $item));
    }

    /**
     * Creates the detection of the cart page.
     *
     * @param bool $isCartPage
     *
     * @return CartPage
     */
    private function createCartPage(bool $isCartPage): CartPage
    {
        $cartPage = $this->createStub(CartPage::class);
        $cartPage->method('isRendered')->willReturn($isCartPage);

        return $cartPage;
    }

    /**
     * Creates the block of the item.
     *
     * @param Item $item
     *
     * @return ItemRenderer
     */
    private function createBlock(Item $item): ItemRenderer
    {
        $block = $this->createStub(ItemRenderer::class);
        $block->method('getItem')->willReturn($item);
        $block->method('getLayout')->willReturn($this->createStub(LayoutInterface::class));

        return $block;
    }
}
