<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionCart\Block\Cart\Item;

use Infrangible\CatalogProductOptionCart\Model\OptionRows;
use Magento\Catalog\Helper\Product\Configuration;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Tax\Model\Config;

/**
 * The options with a price of a cart item, followed by the actions of the item.
 */
class Options extends Template
{
    /** @var string */
    protected $_template = 'Infrangible_CatalogProductOptionCart::cart/item/options.phtml';

    /**
     * @param Context $context
     * @param Configuration $productConfigurationHelper
     * @param OptionRows $optionRows
     * @param PriceCurrencyInterface $priceCurrency
     * @param Config $taxConfig
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected Configuration $productConfigurationHelper,
        protected OptionRows $optionRows,
        protected PriceCurrencyInterface $priceCurrency,
        protected Config $taxConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the options with a price.
     *
     * @return array
     * @phpstan-return array<int, array<string, mixed>>
     */
    public function getOptionList(): array
    {
        $item = $this->getData('item');

        return $item instanceof AbstractItem ? $this->optionRows->getRows($item) : [];
    }

    /**
     * Returns the value of the option like Magento's list of the options, long values are cut.
     *
     * @param array $option
     * @phpstan-param array<string, mixed> $option
     *
     * @return string
     */
    public function getOptionValueHtml(array $option): string
    {
        $value = $this->productConfigurationHelper->getFormattedOptionValue(
            $option,
            [
                'max_length'   => 55,
                'cut_replacer' => ' <a href="#" class="dots tooltip toggle" onclick="return false">...</a>'
            ]
        );

        $html = $value['full_view'] ?? $value['value'] ?? '';

        return is_string($html) ? $html : '';
    }

    /**
     * Returns true if the cart shows prices with and without tax.
     *
     * @return bool
     */
    public function isShowingBothPrices(): bool
    {
        return $this->taxConfig->displayCartPricesBoth();
    }

    /**
     * Returns the price in the currency of the cart, without converting it.
     *
     * @param mixed $price
     *
     * @return string
     */
    public function formatPrice(mixed $price): string
    {
        return $this->priceCurrency->format(is_numeric($price) ? (float)$price : 0.0);
    }
}
