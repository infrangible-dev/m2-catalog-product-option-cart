<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionCart\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductOptionCart\Model\OptionRows;
use Infrangible\CatalogProductOptionPrice\Helper\Data;
use Magento\Catalog\Helper\Product\Configuration;
use Magento\Directory\Model\PriceCurrency;
use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Magento\Tax\Model\Calculation;
use Magento\Tax\Model\Config;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests the rows of the options. The tax rate is 19 % (7 % for the tax class of an option), one unit of the base
 * currency costs two of the cart.
 *
 * The items are partial mocks: their data methods work, the methods that need the database are stubbed.
 */
#[AllowMockObjectsWithoutExpectations]
class OptionRowsTest extends TestCase
{
    /**
     * Prices are converted and multiplied; options without a price have no row, discounts have one.
     *
     * @return void
     */
    public function testRows(): void
    {
        $rows = $this->createOptionRows([1 => 5.0, 2 => 0.0, 3 => -1.0])->getRows($this->createItem(3.0));

        $this->assertSame(
            [
                [
                    'label'          => 'Option 1',
                    'option_id'      => '1',
                    'price_excl_tax' => 30.0,
                    'price_incl_tax' => 35.7,
                    'price'          => 35.7
                ],
                [
                    'label'          => 'Option 3',
                    'option_id'      => '3',
                    'price_excl_tax' => -6.0,
                    'price_incl_tax' => -7.14,
                    'price'          => -7.14
                ]
            ],
            $rows
        );
    }

    /**
     * Prices of a shop with prices including tax contain the tax; a cart without tax shows them without it.
     *
     * @return void
     */
    public function testPricesIncludingTax(): void
    {
        $rows = $this->createOptionRows([1 => 5.95], true, true)->getRows($this->createItem(1.0));

        $this->assertSame([10.0, 11.9, 10.0], $this->getPrices($rows[0] ?? []));
    }

    /**
     * Differences from rounding are added to the highest price, bigger differences are not hidden.
     *
     * @return void
     */
    public function testRounding(): void
    {
        $optionRows = $this->createOptionRows([1 => 5.0, 3 => 1.0]);

        $rows = $optionRows->getRows(
            $this->createItem(1.0, ['row_options_price' => 12.01, 'row_options_price_incl_tax' => 20.0])
        );

        $this->assertSame([10.01, 11.9, 11.9], $this->getPrices($rows[0] ?? []));
        $this->assertSame([2.0, 2.38, 2.38], $this->getPrices($rows[1] ?? []));
    }

    /**
     * Observers can add a row, change its price and charge it once.
     *
     * @return void
     */
    public function testObserverChangesRow(): void
    {
        $optionRows = $this->createOptionRows(
            [2 => 0.0],
            false,
            false,
            ['price' => 7.0, 'attached' => false, 'display' => true]
        );

        $rows = $optionRows->getRows($this->createItem(3.0));

        $this->assertSame([14.0, 16.66, 16.66], $this->getPrices($rows[0] ?? []));
    }

    /**
     * Options that are charged once can have another tax rate than the product; the rows still add up.
     *
     * @return void
     */
    public function testTaxClassOfOption(): void
    {
        $observerData = ['price' => 5.0, 'attached' => false, 'tax_class_id' => '3', 'display' => true];
        $optionRows = $this->createOptionRows([1 => 5.0], false, false, $observerData);
        $item = $this->createItem(3.0, ['row_options_price' => 10.0, 'row_options_price_incl_tax' => 11.9]);

        $this->assertSame([10.0, 10.7, 10.7], $this->getPrices($optionRows->getRows($item)[0] ?? []));
        $this->assertEqualsWithDelta([0.0, -1.2], $optionRows->getTaxDifference($item), 0.0001);
    }

    /**
     * Prices that are charged per piece are taxed like the product.
     *
     * @return void
     */
    public function testTaxClassOfAttachedOptionIsIgnored(): void
    {
        $optionRows = $this->createOptionRows([1 => 5.0], false, false, ['tax_class_id' => '3']);

        $this->assertSame([0.0, 0.0], $optionRows->getTaxDifference($this->createItem(1.0)));
    }

    /**
     * Options with a price are removed from the list, others and entries of other modules stay.
     *
     * @return void
     */
    public function testRemoveFromList(): void
    {
        $free = ['label' => 'Free', 'option_id' => 2];
        $other = ['label' => 'Other'];

        $this->assertSame(
            [1 => $free, 3 => $other],
            $this->createOptionRows([1 => 5.0, 2 => 0.0, 3 => -1.0])->removeFromList(
                $this->createItem(1.0),
                [['label' => 'Paid', 'option_id' => '1'], $free, ['label' => 'Discount', 'option_id' => 3], $other]
            )
        );
    }

    /**
     * Observers can remove options without a price from the list.
     *
     * @return void
     */
    public function testObserverRemovesFromList(): void
    {
        $optionRows = $this->createOptionRows([2 => 0.0], false, false, ['display' => false]);

        $this->assertSame([], $optionRows->removeFromList($this->createItem(1.0), [['option_id' => '2']]));
    }

    /**
     * Returns the prices of a row.
     *
     * @param array $row
     * @phpstan-param array<string, mixed> $row
     *
     * @return array
     * @phpstan-return array<int, mixed>
     */
    private function getPrices(array $row): array
    {
        return [$row['price_excl_tax'] ?? null, $row['price_incl_tax'] ?? null, $row['price'] ?? null];
    }

    /**
     * Creates an item.
     *
     * @param float $qty
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     *
     * @return Item
     */
    private function createItem(float $qty, array $data = []): Item
    {
        $item = $this->getMockBuilder(Item::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getTotalQty', 'getStore', 'getQuote'])
            ->getMock();
        $item->method('getTotalQty')->willReturn($qty);
        $item->method('getQuote')->willReturn($this->createStub(Quote::class));
        $item->setData($data + ['tax_percent' => '19.0000']);

        return $item;
    }

    /**
     * Creates the rows for an item with the options 1 to 3.
     *
     * @param array $optionPrices
     * @phpstan-param array<int, float> $optionPrices
     * @param bool $priceIncludesTax
     * @param bool $displayExclTax
     * @param array $observerData set by the observers of the events
     * @phpstan-param array<string, mixed> $observerData
     *
     * @return OptionRows
     */
    private function createOptionRows(
        array $optionPrices,
        bool $priceIncludesTax = false,
        bool $displayExclTax = false,
        array $observerData = []
    ): OptionRows {
        $optionPriceHelper = $this->createStub(Data::class);
        $optionPriceHelper->method('getItemOptionBasePrices')->willReturn($optionPrices);
        $optionPriceHelper->method('floatValue')->willReturnCallback(
            fn (mixed $value): float => is_numeric($value) ? (float)$value : 0.0
        );

        $configurationHelper = $this->createStub(Configuration::class);
        $configurationHelper->method('getCustomOptions')->willReturn(
            array_map(fn (int $id): array => ['label' => 'Option ' . $id, 'option_id' => (string)$id], [1, 2, 3])
        );

        $eventManager = $this->createStub(ManagerInterface::class);
        $eventManager->method('dispatch')->willReturnCallback(
            function (string $name, array $data) use ($observerData): void {
                $transportObject = $data['data'] ?? null;

                if ($transportObject instanceof DataObject) {
                    $transportObject->addData($observerData);
                }
            }
        );

        $priceCurrency = $this->createStub(PriceCurrency::class);
        $priceCurrency->method('convert')->willReturnCallback(fn (float $price): float => $price * 2);
        $priceCurrency->method('roundPrice')->willReturnCallback(fn (float $price): float => round($price, 2));

        $taxCalculation = $this->createStub(Calculation::class);
        $taxCalculation->method('calcTaxAmount')->willReturnCallback(
            fn (float $price, float $rate, bool $includesTax): float =>
                round($includesTax ? $price - $price / (1 + $rate / 100) : $price * $rate / 100, 2)
        );

        $taxCalculation->method('getRateRequest')->willReturn(new DataObject());
        $taxCalculation->method('getRate')->willReturn(7.0);

        $taxConfig = $this->createStub(Config::class);
        $taxConfig->method('priceIncludesTax')->willReturn($priceIncludesTax);
        $taxConfig->method('displayCartPricesExclTax')->willReturn($displayExclTax);

        return new OptionRows(
            $optionPriceHelper,
            $configurationHelper,
            $eventManager,
            $priceCurrency,
            $taxCalculation,
            $taxConfig,
            new Variables()
        );
    }
}
