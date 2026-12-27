<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionCart\Plugin\Weee\Block\Item\Price;

use Infrangible\CatalogProductOptionCart\Model\CartPage;
use Infrangible\CatalogProductOptionCart\Model\OptionRows;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Weee\Block\Item\Price\Renderer as PriceRenderer;

/**
 * Shows the prices of the items on the cart page without the options, which have their own rows there.
 */
class Renderer
{
    /**
     * @param CartPage $cartPage
     * @param OptionRows $optionRows
     */
    public function __construct(protected CartPage $cartPage, protected OptionRows $optionRows)
    {
    }

    /**
     * Price of one piece with tax.
     *
     * @param PriceRenderer $subject
     * @param float|int|string|null $result
     *
     * @return float|int|string|null
     * @throws LocalizedException
     */
    public function afterGetUnitDisplayPriceInclTax(
        PriceRenderer $subject,
        float|int|string|null $result
    ): float|int|string|null {
        return $this->withoutOptions($subject, $result, 'options_price_incl_tax', true);
    }

    /**
     * Price of one piece without tax.
     *
     * @param PriceRenderer $subject
     * @param float|int|string|null $result
     *
     * @return float|int|string|null
     * @throws LocalizedException
     */
    public function afterGetUnitDisplayPriceExclTax(
        PriceRenderer $subject,
        float|int|string|null $result
    ): float|int|string|null {
        return $this->withoutOptions($subject, $result, 'options_price', false);
    }

    /**
     * Price of the row with tax.
     *
     * @param PriceRenderer $subject
     * @param float|int|string|null $result
     *
     * @return float|int|string|null
     * @throws LocalizedException
     */
    public function afterGetRowDisplayPriceInclTax(
        PriceRenderer $subject,
        float|int|string|null $result
    ): float|int|string|null {
        return $this->withoutOptions($subject, $result, 'row_options_price_incl_tax', true);
    }

    /**
     * Price of the row without tax.
     *
     * @param PriceRenderer $subject
     * @param float|int|string|null $result
     *
     * @return float|int|string|null
     * @throws LocalizedException
     */
    public function afterGetRowDisplayPriceExclTax(
        PriceRenderer $subject,
        float|int|string|null $result
    ): float|int|string|null {
        return $this->withoutOptions($subject, $result, 'row_options_price', false);
    }

    /**
     * Returns the price without the price of the options.
     *
     * @param PriceRenderer $subject
     * @param float|int|string|null $price
     * @param string $optionsPriceField
     * @param bool $inclTax
     *
     * @return float|int|string|null
     * @throws LocalizedException
     */
    protected function withoutOptions(
        PriceRenderer $subject,
        float|int|string|null $price,
        string $optionsPriceField,
        bool $inclTax
    ): float|int|string|null {
        $item = $subject->getItem();
        $optionsPrice = $item instanceof AbstractItem ? $item->getData($optionsPriceField) : null;

        if ($item instanceof AbstractItem && is_numeric($price) && is_numeric($optionsPrice) &&
            $this->cartPage->isRendered($subject->getLayout())) {
            $taxDifference = $this->optionRows->getTaxDifference($item)[$inclTax ? 1 : 0];

            return (float)$price - (float)$optionsPrice - $taxDifference;
        }

        return $price;
    }
}
