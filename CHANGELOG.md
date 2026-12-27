# Changelog

## 2.0.1

### Fixed

- Options that are charged once and have another tax class than the product of the cart item, for example products of
  `infrangible/m2-catalog-product-option-product` 2.0.3, were shown with the tax rate of the product. Their price and
  the unit price of the item were wrong in carts that show prices including tax; the totals were right.

### Added

- Observers of the event `catalog_product_option_price_item_options` can set `tax_class_id` for options that are charged
  once.

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-catalog-product-option-price` 3.0.2, `infrangible/m2-core` 5.0 and
  `infrangible/m2-foundation` 3.0.
- The prices of the events `catalog_product_option_price_item_options` and `catalog_product_option_price_item_renderer`
  are always the configured prices in the base currency, with or without tax like the prices of the products. The
  module converts the currency and the tax after the event.
- The block `Block\Cart\Item\Options` has other constructor arguments and methods; themes with an own copy of the
  template `cart/item/options.phtml` need to update it.

### Fixed

- The prices of the options were not converted into the currency of the cart.
- The prices of the options followed the tax display of the catalog instead of the one of the cart, so that they could
  be without tax next to item prices with tax.
- Options that reduce the price were not shown with their price, although the price of the item was shown without the
  reduction. They have a row with a negative price now.
- The mini cart, the orders of the customer, the checkout with multiple addresses and other pages with cart items
  showed the item prices without the options, but no separate rows for them. The prices are only separated on the cart
  page now.
- Line breaks of text options are kept.

### Changed

- If the cart shows prices with and without tax, the options show both as well.
- The rows of the options and the row of the item add up to the row total to the cent; differences from rounding are
  added to the highest option price.

### Added

- Translations into 24 languages and regions.
- Unit tests.
