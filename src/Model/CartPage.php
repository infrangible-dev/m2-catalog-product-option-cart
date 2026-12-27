<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionCart\Model;

use Magento\Framework\View\LayoutInterface;

/**
 * Finds out if the cart page is rendered.
 *
 * Magento uses the same blocks for the mini cart, the review pages of some payment methods, the checkout with multiple
 * addresses and the orders of the customer. The options have no separate rows there, so nothing may be separated.
 */
class CartPage
{
    /** Layout handle of the cart page. */
    protected const HANDLE = 'checkout_cart_index';

    /**
     * Returns true if the layout is the one of the cart page.
     *
     * @param LayoutInterface $layout
     *
     * @return bool
     */
    public function isRendered(LayoutInterface $layout): bool
    {
        return in_array(self::HANDLE, $layout->getUpdate()->getHandles(), true);
    }
}
