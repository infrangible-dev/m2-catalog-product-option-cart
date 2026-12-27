<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionCart\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductOptionPrice\Helper\Data;
use Magento\Catalog\Helper\Product\Configuration;
use Magento\Directory\Model\PriceCurrency;
use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Tax\Model\Calculation;
use Magento\Tax\Model\Config;

/**
 * The options of a cart item that are shown in separate rows, with their prices.
 */
class OptionRows
{
    /** Smaller prices are not shown. */
    protected const MIN_PRICE = 0.0001;

    /** The smallest difference between two prices. */
    protected const CENT = 0.01;

    /**
     * @param Data $optionPriceHelper
     * @param Configuration $configurationHelper
     * @param ManagerInterface $eventManager
     * @param PriceCurrency $priceCurrency
     * @param Calculation $taxCalculation
     * @param Config $taxConfig
     * @param Variables $variables
     */
    public function __construct(
        protected Data $optionPriceHelper,
        protected Configuration $configurationHelper,
        protected ManagerInterface $eventManager,
        protected PriceCurrency $priceCurrency,
        protected Calculation $taxCalculation,
        protected Config $taxConfig,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the options with a separate row: the options that change the price.
     *
     * The rows have the label and the value of Magento and the prices "price_excl_tax" and "price_incl_tax" of the
     * whole quantity in the currency of the cart; "price" is the one that the cart shows first.
     *
     * Observers of the event "catalog_product_option_price_item_options" can change the price (in the base currency,
     * with or without tax like the prices of the products), "display", "attached" (false: the price is charged once
     * instead of per piece) and, for prices that are charged once, "tax_class_id" (if not the one of the product).
     *
     * @param AbstractItem $item
     *
     * @return array
     * @phpstan-return array<int, array<string, mixed>>
     */
    public function getRows(AbstractItem $item): array
    {
        [$rows, $prices, $taxDifference] = $this->calculateRows($item);

        $exclTax = $this->adjustToSum($item, array_column($prices, 0), 'row_options_price', $taxDifference[0]);
        $inclTax = $this->adjustToSum($item, array_column($prices, 1), 'row_options_price_incl_tax', $taxDifference[1]);
        $showExclTax = $this->taxConfig->displayCartPricesExclTax($item->getStore());

        foreach (array_keys($rows) as $key) {
            $rows[$key]['price_excl_tax'] = $exclTax[$key];
            $rows[$key]['price_incl_tax'] = $inclTax[$key];
            $rows[$key]['price'] = $showExclTax ? $exclTax[$key] : $inclTax[$key];
        }

        return $rows;
    }

    /**
     * Returns the difference between the prices of the options and the option prices that are stored in the item.
     *
     * The stored prices are calculated with the tax rate of the product. They differ for options that are charged once
     * and have another tax class. The difference is the same for one piece and for the row.
     *
     * @param AbstractItem $item
     *
     * @return float[] for the price without and with tax
     * @phpstan-return array{0: float, 1: float}
     */
    public function getTaxDifference(AbstractItem $item): array
    {
        return $this->calculateRows($item)[2];
    }

    /**
     * Returns the options with a separate row and their prices.
     *
     * The prices are without and with tax, followed by the sums described in getTaxDifference().
     *
     * @param AbstractItem $item
     *
     * @return array
     * @phpstan-return array{
     *     0: list<array<string, mixed>>,
     *     1: list<array{0: float, 1: float}>,
     *     2: array{0: float, 1: float}
     * }
     */
    protected function calculateRows(AbstractItem $item): array
    {
        $optionPrices = $this->optionPriceHelper->getItemOptionBasePrices($item);
        $itemTaxRate = $this->optionPriceHelper->floatValue($item->getData('tax_percent'));

        $rows = [];
        $prices = [];
        $taxDifference = [0.0, 0.0];

        foreach ($this->configurationHelper->getCustomOptions($item) as $option) {
            $optionId = is_numeric($option['option_id'] ?? null) ? (int)$option['option_id'] : 0;

            if (! array_key_exists($optionId, $optionPrices)) {
                continue;
            }

            $transportObject = new DataObject(
                [
                    'item'      => $item,
                    'option_id' => $optionId,
                    'price'     => $optionPrices[$optionId],
                    'attached'  => true,
                    'display'   => $this->hasPrice($optionPrices[$optionId])
                ]
            );

            $this->eventManager->dispatch('catalog_product_option_price_item_options', ['data' => $transportObject]);

            if (! $transportObject->getData('display')) {
                continue;
            }

            $basePrice = $this->optionPriceHelper->floatValue($transportObject->getData('price'));
            $attached = (bool)$transportObject->getData('attached');
            $taxClassId = $transportObject->getData('tax_class_id');

            $rowPrices = $this->getRowPrices($item, $basePrice, $attached, $itemTaxRate);

            if (! $attached && is_numeric($taxClassId)) {
                $itemPrices = $rowPrices;
                $rowPrices =
                    $this->getRowPrices($item, $basePrice, false, $this->getTaxRate($item, (int)$taxClassId));

                $taxDifference[0] += $rowPrices[0] - $itemPrices[0];
                $taxDifference[1] += $rowPrices[1] - $itemPrices[1];
            }

            $rows[] = $option;
            $prices[] = $rowPrices;
        }

        return [$rows, $prices, $taxDifference];
    }

    /**
     * Returns the tax rate of the tax class for the customer and the addresses of the cart.
     *
     * @param AbstractItem $item
     * @param int $taxClassId
     *
     * @return float
     */
    protected function getTaxRate(AbstractItem $item, int $taxClassId): float
    {
        $quote = $item->getQuote();
        $customerId = $quote->getData('customer_id');

        $taxRateRequest = $this->taxCalculation->getRateRequest(
            $quote->getShippingAddress(),
            $quote->getBillingAddress(),
            $quote->getCustomerTaxClassId(),
            $quote->getStoreId(),
            is_numeric($customerId) ? (int)$customerId : null
        );

        $taxRateRequest->setData('product_class_id', $taxClassId);

        return $this->optionPriceHelper->floatValue($this->taxCalculation->getRate($taxRateRequest));
    }

    /**
     * Removes the options with a separate row from the list below the name of the product.
     *
     * Observers of the event "catalog_product_option_price_item_renderer" can change "display" (true: the option stays
     * in the list).
     *
     * @param AbstractItem $item
     * @param array $options
     * @phpstan-param array<int|string, mixed> $options
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    public function removeFromList(AbstractItem $item, array $options): array
    {
        $removedIds = [];

        foreach ($this->optionPriceHelper->getItemOptionBasePrices($item) as $optionId => $optionPrice) {
            $transportObject = new DataObject(
                [
                    'item'      => $item,
                    'option_id' => $optionId,
                    'price'     => $optionPrice,
                    'display'   => ! $this->hasPrice($optionPrice)
                ]
            );

            $this->eventManager->dispatch('catalog_product_option_price_item_renderer', ['data' => $transportObject]);

            if (! $transportObject->getData('display')) {
                $removedIds[] = (string)$optionId;
            }
        }

        return array_filter(
            $options,
            fn (mixed $option): bool => ! is_array($option) || ! in_array(
                $this->variables->stringValueOrDefault($option['option_id'] ?? null),
                $removedIds,
                true
            )
        );
    }

    /**
     * Returns true if the option changes the price, also if it reduces it.
     *
     * @param float $price
     *
     * @return bool
     */
    protected function hasPrice(float $price): bool
    {
        return abs($price) >= self::MIN_PRICE;
    }

    /**
     * Returns the price of the row without and with tax in the currency of the cart.
     *
     * @param AbstractItem $item
     * @param float $basePrice
     * @param bool $attached
     * @param float $taxRate
     *
     * @return float[]
     * @phpstan-return array{0: float, 1: float}
     */
    protected function getRowPrices(AbstractItem $item, float $basePrice, bool $attached, float $taxRate): array
    {
        $qty = $attached ? $this->optionPriceHelper->floatValue($item->getTotalQty()) : 1.0;
        $price = $this->priceCurrency->roundPrice($this->priceCurrency->convert($basePrice, $item->getStore()));
        $rowPrice = $this->priceCurrency->roundPrice($price * $qty);

        $priceIncludesTax = $this->taxConfig->priceIncludesTax($item->getStore());
        $taxAmount = $this->taxCalculation->calcTaxAmount(
            $rowPrice,
            $taxRate,
            $priceIncludesTax
        );

        return $priceIncludesTax ? [$this->priceCurrency->roundPrice($rowPrice - $taxAmount), $rowPrice] :
            [$rowPrice, $this->priceCurrency->roundPrice($rowPrice + $taxAmount)];
    }

    /**
     * Adds differences from rounding each option to the highest price, so that the rows add up to the row total.
     *
     * @param AbstractItem $item
     * @param float[] $prices
     * @phpstan-param array<int, float> $prices
     * @param string $sumField the price of all options of the item
     * @param float $taxDifference see getTaxDifference()
     *
     * @return float[]
     * @phpstan-return array<int, float>
     */
    protected function adjustToSum(AbstractItem $item, array $prices, string $sumField, float $taxDifference): array
    {
        $sum = $item->getData($sumField);

        if ($prices === [] || ! is_numeric($sum)) {
            return $prices;
        }

        $difference = $this->priceCurrency->roundPrice((float)$sum + $taxDifference - array_sum($prices));
        $maxDifference = self::CENT * count($prices) * max(1.0, $item->getTotalQty());

        if ($difference !== 0.0 && abs($difference) <= $maxDifference) {
            $amounts = array_map('abs', $prices);
            $highest = (int)array_search(max($amounts), $amounts, true);

            $prices[$highest] = $this->priceCurrency->roundPrice($prices[$highest] + $difference);
        }

        return $prices;
    }
}
