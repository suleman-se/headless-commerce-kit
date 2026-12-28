=== Headless Commerce Kit ===
Contributors: msulemandev
Tags: headless, woocommerce, cors, rest-api, nextjs
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Runs WordPress and WooCommerce as the backend of a headless storefront built with Next.js, React, Vue or anything else.

== Description ==

One plugin with the parts a headless WooCommerce storefront needs from WordPress. Everything is set on one page, under Settings > Headless Commerce Kit. No code, and nothing to add to `wp-config.php`.

= Connect in three steps =

1. Fill in the address of your storefront.
2. Fill in its webhook URL, if it has one, and press "Send a test".
3. Press "Make the file": you get a ready `.env` text with every address and key, a new WooCommerce API key included.

= Features =

Each can be switched on or off.

* **Browser access (CORS)**: your storefront's addresses may call the REST API and the WooCommerce Store API (cart, checkout).
* **Login**: checks a username and password, and answers with a signed token (JWT).
* **Sign-up**: makes customer accounts.
* **Password reset**: emails a link to your storefront's reset page, and sets the new password.
* **Wishlist**: signed-in customers save products for later. The list is kept with their account, so it is the same on every device. No other wishlist plugin is needed.
* **Newsletter**: keeps a list of subscribers, welcomes new ones, and exports the list as CSV. Off at first.
* **Contact form**: stores messages, emails them to you, and lists them under Tools > Contact messages. Off at first.
* **Shop details**: logo, phone, address, opening hours and social links, and from WooCommerce the ways to pay that are switched on, their descriptions and instructions, your bank accounts, what delivery costs, your country's regions and how prices are written. Your storefront reads them, so you change them here and not in its code.
* **Home page**: heading, text, button, a slide show, the categories and products to show, and the text for search engines.
* **Texts and menus**: menus made under Appearance > Menus for the top and bottom of your storefront, the text at the bottom of every page, a note for every product, and the product attributes customers can filter by.
* **Webhooks**: tell your storefront when a product, category, page, menu, shop detail or delivery price changes. The plugin sets up WooCommerce's product webhooks, and sends the category ones WooCommerce does not have.
* **Emails**: write your own welcome and password reset emails.
* **Backend-only mode**: closes WordPress's own public pages, redirects visitors to your storefront (the link of a product, category or page to the same one there, when you fill in where your storefront shows them), and switches off features a headless site does not use. Off at first.
* **Development mode**: lets a WordPress and a storefront on your own computer work together over http.

WooCommerce 7.4 or newer is needed for the cart, checkout, sign-up, payments, delivery and webhooks. The rest works without it.

= Protection =

* Login, sign-up, password reset, wishlist, newsletter, contact form and shop details answer only requests that carry your storefront key. You can switch that off, but never for wishlists.
* Login and password reset are for customers. Staff accounts, such as administrators, use the WordPress login.
* Wrong passwords lock an account's storefront login for a while. You choose how many, and for how long.
* One visitor can only guess so many passwords, make so many accounts and send so many messages. You choose the numbers. For this, your storefront sends each visitor's IP address in the `X-Visitor-IP` header.
* Password reset gives the same answer whether or not an address has an account, and limits emails to one address.
* Every webhook is signed. There is always a secret: the plugin makes one, and refuses one of your own with fewer than 16 characters.
* Only the addresses you list may read the REST API from a browser. A live site accepts only https addresses.
* Development mode has no effect on a site with a public address.
* Answers tell CDNs and cache plugins not to keep them. Nobody else gets them, and a changed bank account shows at once.

= Endpoints =

Send the storefront key in the `X-Storefront-Key` header, and the visitor's IP address in `X-Visitor-IP`.

* `POST /wp-json/jwt-auth/v1/token`: `username`, `password`
* `POST /wp-json/hck/v1/register`: `email`, `password`
* `POST /wp-json/wp/v2/users/forgot-password`: `email`
* `POST /wp-json/wp/v2/users/reset-password`: `key`, `login`, `password`
* `POST /wp-json/wp/v2/subscribe` (also `/wp-json/wc/v3/subscribe`): `email`
* `POST /wp-json/wc/v3/contact`: `name`, `email`, `comment`, optionally `phone`
* `GET /wp-json/hck/v1/shop`: `name`, `tagline`, `logo`, `icon`, `share_image`, `phone`, `email`, `address`, `hours`, `social`, and:
 * `home` and `texts`: what you fill in on the tabs "Home page" and "Texts and menus"
 * `menus`: `header` and `footer`, each a list of entries with `label`, `type`, `slug`, `url`, `new_tab` and `items`
 * `filters`: the product attributes customers can filter by
 * `currency` and `country`: how prices are written, and your country's regions
 * `payment_methods`: the ways to pay that are switched on, each with `id`, `title`, `description`, `instructions` and `accounts`. The two texts are HTML, without scripts. Only bank transfer has accounts.
 * `bank_coupon`: the code of the coupon for customers who pay by bank transfer
 * `delivery`: `price` and `free_from` for your shop's own country, or `null` when WooCommerce has no fixed price
 * `placeholder`: WooCommerce's picture for products without one
 * `shop_pages`: the slugs of WooCommerce's own pages, such as the cart. Your storefront has its own, so leave these out
 * `wishlist`, `newsletter`, `contact` and `signup`: whether each is switched on
* `GET /wp-json/hck/v1/wishlist/{customer}`: the customer's products, the newest first, each with `product_id` and `date_added`
* `POST` and `DELETE /wp-json/hck/v1/wishlist/{customer}/{product}`: adds or removes a product, and answers with the list. Take the customer's id from your storefront's own session, never from the browser.

What you have not filled in is an empty text, so that your storefront can leave it out.

= Webhooks =

Every webhook is signed the way WooCommerce signs its own: `X-WC-Webhook-Signature` is the base64 HMAC-SHA256 of the body, made with your webhook secret. The topic is in `X-WC-Webhook-Topic`:

* `product.created`, `product.updated`, `product.deleted`: WooCommerce's own
* `product_category.created`, `product_category.updated`, `product_category.deleted`: when a slug changes, `deleted` is sent for the old slug too
* `product_attribute.updated`: the choices of an attribute changed, such as the name of a colour or the order of the sizes
* `page.updated`: a published page changed, appeared or is gone. When a slug changes, it is sent for the old slug too
* `shop.updated`: something in the answer of `/hck/v1/shop` changed, such as a setting, a menu, the currency or what delivery costs

Category, attribute, page and shop messages are sent at once. Product messages wait in WooCommerce's queue, and arrive within about a minute.

== Installation ==

1. Upload the plugin under Plugins > Add New > Upload Plugin, and activate it.
2. Open Settings > Permalinks, choose anything except "Plain", and press "Save Changes", even if it is chosen already.
3. Open Settings > Headless Commerce Kit > Connect. Set the frontend URL. Add its www address, and any staging address, as other allowed addresses.
4. Press "Make the file" and give the text to your storefront's server. Never use the keys in code that runs in the browser.
5. Go through the other tabs: switch on what you need, and fill in your shop details.

These constants in `wp-config.php` are optional, for sites that keep keys out of the database: `HCK_STOREFRONT_KEY`, `HCK_WEBHOOK_SECRET` and `JWT_AUTH_SECRET_KEY`. Each replaces the one on the Connect tab.

= Moving from the older plugins =

This plugin replaces Headless WP API Pro, Headless Lock Pro and contact-form. Activate it while they are still active, so it can import their settings. Each feature waits until the older plugin that does the same job is deactivated.

Fill in the webhook URL yourself, press "Make the file", and give your storefront its new keys before you deactivate the older plugins.

== Frequently Asked Questions ==

= Do I have to set a JWT secret in wp-config.php? =

No. The plugin makes a random key when you activate it, and signs login tokens with it. To keep that key out of the database, set your own above the line "That's all, stop editing!": `define( 'JWT_AUTH_SECRET_KEY', 'a long random text' );`

The `JWT_SECRET_KEY` in the settings file is another key, and not for WordPress: your storefront signs its own sign-in cookie with it.

= Does the login token sign a user in to the WordPress REST API? =

No. It tells your storefront who logged in. PHP code can check one with `HeadlessCommerceKit\Jwt_Login::verify_token( $token )`.

= Why does login answer "This endpoint only answers the storefront"? =

The request has no storefront key, or a wrong one. Send it from your storefront's server in the `X-Storefront-Key` header. If your storefront has no server, you can switch the key off under Protection, but then anyone can call these endpoints.

= Why does somebody get "Too many attempts"? =

They tried too often. The limits are on the Protection tab. Many people on one network can count as one visitor, so raise "How often for one visitor" if this happens to real customers.

= Why does my storefront on localhost get a CORS error? =

A live site accepts only https addresses. If this WordPress runs on your own computer, switch on development mode on the Connect tab.

= Does it work behind a CDN, or with a cache plugin? =

Yes. The plugin's own answers are never kept. If your storefront still shows something old, press "Send a test" on the Connect tab: it says whether your storefront gets the messages.

= Why does a new price take a minute to reach my storefront? =

WooCommerce puts messages about products in a queue. The queue moves when somebody visits WordPress or your storefront's cart, about once a minute.

= Why does every address answer 404? =

Open Settings > Permalinks, choose anything except "Plain", and press "Save Changes". On Apache, only this button writes the file that switches the addresses on. On nginx, the site's settings need `try_files $uri $uri/ /index.php?$args;`.

= Why does WooCommerce answer "Sorry, you cannot list resources" to a right key? =

Your server drops the sign-in header. Save the permalinks again, or ask your host to pass on the `Authorization` header (`CGIPassAuth On` in Apache). A live site also needs https.

= Can I move my shop to another host? =

Yes. Settings, keys, wishlists, subscribers and messages are in WordPress's database, so they come along with it. If an address changes, correct it on the Connect tab, press "Make the file", give the new text to your storefront, and press "Send a test".

= Can I add a captcha to the contact form? =

Yes: return a `WP_Error` from the `hck_contact_accept` filter to refuse a message. The Protection tab limits how many messages one address can send.

= Which filters and actions are there? =

* `hck_allowed_origins`: addresses that may call the site from a browser
* `hck_password_reset_url`: the page password reset emails link to
* `hck_jwt_lifetime`: seconds a login token is valid, instead of the days in the settings
* `hck_open_paths`: paths that stay public in backend-only mode
* `hck_contact_accept`: whether a contact message is accepted
* `hck_newsletter_subscribed` (action): a new subscriber, to pass on to a mailing service

= What happens when I delete the plugin? =

Its settings are removed. Contact messages, newsletter subscribers and wishlists stay in the database, and the API keys and webhooks it made stay in WooCommerce.

= My storefront reads other variable names =

Keep the values from the settings file, and change the names to the ones it reads.

== Changelog ==

= 1.5.1 =
* New: the message `product_attribute.updated`, when the choices of an attribute change.
* Fixed: `product.updated` is also sent when a scheduled product is published.
* Fixed: `product_category.updated` is also sent when an app changes only a category's picture.
* Fixed: `page.updated` is also sent for the old address of a page that has a new one or goes to the trash.
* Fixed: `shop.updated` is also sent for the order of categories, the description of the logo and other pictures of the shop, and a new name of a page, product or category in a menu. It is no longer sent when a picture is deleted that the shop's details don't use.
* Changed: messages about categories are sent when everything about them is saved.

= 1.5.0 =
* New: a **Home page** tab: heading, text, button, slide show, categories, products and the text for search engines.
* New: a **Texts and menus** tab: the bottom of every page, newsletter, a note for every product, and the attributes customers can filter by.
* New: two places under Appearance > Menus, for the top and the bottom of your storefront.
* New: logo, picture for shared links and a coupon for bank transfer on the **Shop details** tab.
* New: the shop details also give the name, tagline and icon of the site, the currency, the country with its regions, and whether newsletter, contact form and sign-up are switched on.
* New: the message `page.updated`, and an "Excerpt" field for pages.
* New: in backend-only mode, the link of a category or page can open it on your storefront.
* Changed: `shop.updated` is also sent for menus, the site's name and WooCommerce's currency and country. Many changes at once send one message.

= 1.4.0 =
* New: a product's link in WordPress can open that product on your storefront, not its start page. Fill in **Product page** on the Backend-only mode tab.

= 1.3.0 =
* New: a wishlist for signed-in customers, kept with their account. Switch it on or off, and choose how many products fit on it, on the Features tab.
* New: the shop details say whether the wishlist is switched on.
* Changed: the TI WooCommerce Wishlist plugin is no longer used. Lists saved in it are not taken over.
* Fixed: a number field left empty on the settings page keeps its saved number.

= 1.2.0 =
* First public version.
