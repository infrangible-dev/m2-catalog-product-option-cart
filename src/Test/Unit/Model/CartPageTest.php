<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionCart\Test\Unit\Model;

use Infrangible\CatalogProductOptionCart\Model\CartPage;
use Magento\Framework\View\Layout\ProcessorInterface;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the detection of the cart page.
 */
class CartPageTest extends TestCase
{
    /**
     * Only the layout of the cart page is one.
     *
     * @dataProvider getHandles
     *
     * @param string[] $handles
     * @param bool $expected
     *
     * @return void
     */
    #[DataProvider('getHandles')]
    public function testIsRendered(array $handles, bool $expected): void
    {
        $update = $this->createStub(ProcessorInterface::class);
        $update->method('getHandles')->willReturn($handles);

        $layout = $this->createStub(LayoutInterface::class);
        $layout->method('getUpdate')->willReturn($update);

        $this->assertSame($expected, (new CartPage())->isRendered($layout));
    }

    /**
     * Returns the layout handles and the expected result.
     *
     * @return array
     * @phpstan-return array<string, array{string[], bool}>
     */
    public static function getHandles(): array
    {
        return [
            'cart page'          => [['default', 'checkout_cart_index', 'checkout_cart_item_renderers'], true],
            'mini cart' => [['default', 'customer_section_load'], false],
            'order'              => [['default', 'sales_order_view'], false],
            'no handles'         => [[], false]
        ];
    }
}
