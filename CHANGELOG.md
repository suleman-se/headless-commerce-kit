# Changelog

Every version of Headless Commerce Kit, the newest first. How to update: [the guide](docs/GUIDE.md#update-move-and-remove-the-plugin). Settings and keys stay with
every update.

- **First number:** your storefront has to be changed.
- **Second number:** something new.
- **Third number:** repairs, and small additions.

## 1.5.1 (2026-12-28)

**New**

- The message `product_attribute.updated`, when the choices of an attribute change.
- [A guide](docs/GUIDE.md) to every feature, for people who use the plugin for the first time.
- The first page on GitHub shows the plugin in pictures.

**Changed**

- Messages about categories are sent when everything about them is saved.

**Repaired**

- `product.updated` is also sent when a scheduled product is published.
- `product_category.updated` is also sent when an app changes only a category's picture.
- `page.updated` is also sent for the old address of a page that has a new one or goes to the trash.
- `shop.updated` is also sent for the order of categories, the description of the logo and other pictures of the shop, and a new name of a page, product or
  category in a menu. It is no longer sent when a picture is deleted that the shop's details don't use.

## 1.5.0 (2026-12-28)

**New**

- A **Home page** tab: heading, text, button, slide show, categories, products and the text for search engines.
- A **Texts and menus** tab: the bottom of every page, newsletter, a note for every product, and the attributes customers can filter by.
- Two places under Appearance → Menus, for the top and the bottom of your storefront.
- Logo, picture for shared links and a coupon for bank transfer on the **Shop details** tab.
- The shop details also give the name, tagline and icon of the site, the currency, the country with its regions, and whether newsletter, contact form and
  sign-up are switched on.
- The message `page.updated`, and an "Excerpt" field for pages.
- In backend-only mode, the link of a category or page can open it on your storefront.

**Changed**

- `shop.updated` is also sent for menus, the site's name and WooCommerce's currency and country. Many changes at once send one message.

## 1.4.0 (2026-12-28)

**New**

- A product's link in WordPress can open that product on your storefront, not its start page. Fill in **Product page** on the Backend-only mode tab.

## 1.3.0 (2026-12-25)

**New**

- A wishlist for signed-in customers, kept with their account. Switch it on or off, and choose how many products fit on it, on the Features tab.
- The shop details say whether the wishlist is switched on.

**Changed**

- The TI WooCommerce Wishlist plugin is no longer used. Lists saved in it are not taken over.

**Repaired**

- A number field left empty on the settings page keeps its saved number.

## 1.2.0 (2026-12-25)

The first public version:

- Sign-in, sign-up and password reset for customers.
- Newsletter with a list to download, and a contact form.
- Shop details: contact details, ways to pay with their texts and bank accounts, what delivery costs.
- Signed messages when a product, category or shop detail changes.
- Your own emails for the newsletter and the password reset.
- Protection: a storefront key, and limits on attempts.
- Backend-only mode, and a development mode for your own computer.
- One button that makes the storefront's settings file, keys included.
