# Settings, keys and filters

[Back to the start](../README.md)

[The settings page](#the-settings-page) · [The settings file](#the-settings-file) · [Filters, actions and constants](#filters-actions-and-constants)

## The settings page

Under **Settings → Headless Commerce Kit**:

| Tab | What you set there |
|---|---|
| Connect | Addresses, keys, the settings file, webhooks, and development mode |
| Features | Switch sign-in, sign-up, password reset, wishlist, newsletter, contact form and shop details on or off |
| Shop details | Logo, picture for shared links, phone, email, address, opening hours, social links, coupon for bank transfer. Shows what WordPress and WooCommerce say about the name, payment, delivery, country and prices |
| Home page | Heading, text, button, pictures, which categories and products to show, and the text for search engines |
| Texts and menus | Text at the bottom of every page, newsletter, a note for every product, and the filters. Links to the menus and pages |
| Emails | Your own welcome and password reset emails |
| Protection | How many attempts are allowed, and for how long an account is locked |
| Backend-only mode | Close WordPress's own public pages, and send visitors to your storefront. With the paths of your pages filled in, a link to a product, category or page opens it there |

**Product page** is the path of one product on your storefront, with `{id}` for its number or `{slug}` for its name in links, such as
`/product/{id}`. **Category page** and **Text page** are the same for a product category and for a page of WordPress, with `{id}` or
`{slug}`. What comes after the `?` in a link, such as `utm_source`, goes along.

Newsletter, contact form and backend-only mode start switched off. The lists are under **Tools → Newsletter subscribers** and
**Tools → Contact messages**.

## The settings file

**Connect → Make the file** gives you this text for your storefront:

| Name | What it is |
|---|---|
| `NEXT_PUBLIC_BASE_URL` | Your storefront's address |
| `NEXT_PUBLIC_BASE_API_URL` | WordPress's API: `https://cms.shop.example/wp-json` |
| `NEXT_PUBLIC_WC_API_URL` | WooCommerce's API: products, orders, customers |
| `NEXT_PUBLIC_WP_API_URL` | WordPress's own part of the API |
| `NEXT_PUBLIC_WS_API_URL` | WooCommerce's Store API: the cart |
| `WC_CONSUMER_KEY`, `WC_CONSUMER_SECRET` | **Secret.** A new WooCommerce API key |
| `STOREFRONT_KEY` | **Secret.** Proves that a request comes from your storefront |
| `WEBHOOK_SECRET` | **Secret.** Proves that a message comes from this WordPress |
| `JWT_SECRET_KEY` | **Secret.** For your storefront's own sign-in cookie. WordPress does not know or need it |

The names are those of a Next.js storefront. If yours reads other names, keep the values and change the names. Never give a
secret a name that starts with `NEXT_PUBLIC_`: that publishes it.

## Filters, actions and constants

| Filter or action | What it changes |
|---|---|
| `hck_allowed_origins` | The addresses that may call this site from a browser |
| `hck_password_reset_url` | The page that password reset emails link to |
| `hck_jwt_lifetime` | How many seconds a login token is valid |
| `hck_open_paths` | Paths that stay public in backend-only mode, such as a payment provider's return page |
| `hck_contact_accept` | Whether a contact message is accepted. Return a `WP_Error` to refuse it, for example after a captcha |
| `hck_newsletter_subscribed` (action) | Runs for every new subscriber, to pass them on to a mailing service |

```php
add_action( 'hck_newsletter_subscribed', function ( $email ) {
	// Tell your mailing service.
} );
```

To keep a key out of the database, set it in `wp-config.php`: `HCK_STOREFRONT_KEY`, `HCK_WEBHOOK_SECRET` or
`JWT_AUTH_SECRET_KEY`. Each replaces the one the plugin made. All three are optional.
