<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionCart\Plugin\Checkout\Block\Cart\Item;

use Infrangible\CatalogProductOptionCart\Block\Cart\Item\Options;
use Infrangible\CatalogProductOptionCart\Model\CartPage;
use Infrangible\CatalogProductOptionCart\Model\OptionRows;
use Infrangible\Core\Helper\Block;
use Magento\Checkout\Block\Cart\Item\Renderer as ItemRenderer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Moves the options with a price of the cart page from the list of all options to separate rows.
 */
class Renderer
{
    /**
     * @param CartPage $cartPage
     * @param OptionRows $optionRows
     * @param Block $blockHelper
     */
    public function __construct(
        protected CartPage $cartPage,
        protected OptionRows $optionRows,
        protected Block $blockHelper
    ) {
    }

    /**
     * Removes the options with a price.
     *
     * @param ItemRenderer $subject
     * @param array $result
     * @phpstan-param array<int|string, mixed> $result
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     * @throws LocalizedException
     */
    public function afterGetOptionList(ItemRenderer $subject, array $result): array
    {
        return $this->cartPage->isRendered($subject->getLayout()) ?
            $this->optionRows->removeFromList($subject->getItem(), $result) : $result;
    }

    /**
     * Adds the options with a price before the actions of the item.
     *
     * @param ItemRenderer $subject
     * @param string $result
     * @param AbstractItem $item
     *
     * @return string
     * @throws LocalizedException
     */
    public function afterGetActions(ItemRenderer $subject, string $result, AbstractItem $item): string
    {
        return $this->cartPage->isRendered($subject->getLayout()) ? $this->blockHelper->renderChildBlock(
            $subject,
            Options::class,
            ['item' => $item, 'action_html' => $result]
        ) : $result;
    }
}
