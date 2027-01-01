# Infrangible Catalog Product Option Cart

Shows the custom options that change the price as separate rows with their own prices below each item of the cart.

## Behavior

- Options with a price are moved from the list below the name of the product to the table "Selected product options" of
  the item, with label, value and the price for the whole quantity. Options that reduce the price have a negative price.
- The unit price and the subtotal of the item are shown without these options. The subtotal and the option rows add up
  to the row total of Magento.
- The prices have the currency of the cart and follow its tax display (Stores > Configuration > Sales > Tax > Shopping
  Cart Display Settings > Display Prices).
- Options without a price stay in the list below the name of the product.
- Only the cart page is changed. The mini cart, the checkout and the orders show the item prices including the options,
  like Magento.

There is nothing to configure.

## Events

Other modules can change the options of the cart, for example
[Infrangible Catalog Product Option Product](https://www.infrangible.dev/modules/catalog-product-option-product). Both
events have a data object `data` with `item`, `option_id`, `price` (in the base currency, as configured) and `display`:

| Event                                        | Purpose                                                        |
|----------------------------------------------|----------------------------------------------------------------|
| `catalog_product_option_price_item_renderer` | `display`: whether the option stays in the list of the options |
| `catalog_product_option_price_item_options`  | `display`: whether the option has a row, `price`, `attached`   |

With `attached` set to false, the price is charged once instead of per piece. For these options, `tax_class_id` can be
set to the tax class of the price, if it is not the one of the product (0 for no tax).

## Hyvä

For stores with a Hyvä theme, install
[Infrangible Catalog Product Option Cart Hyvä](https://www.infrangible.dev/modules/catalog-product-option-cart-hyva)
(`infrangible/m2-catalog-product-option-cart-hyva`) as well.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-catalog-product-option-cart
bin/magento module:enable Infrangible_CatalogProductOptionCart
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Catalog Product Option Cart is licensed under the MIT License - see the LICENSE file for details.
