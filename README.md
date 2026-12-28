# Headless Commerce Kit

A WordPress plugin that makes WordPress and WooCommerce the backend of a headless storefront, built with Next.js, React,
Vue or anything else that can make a web request.

It adds what a storefront needs and WooCommerce's own API leaves out: sign-in and sign-up for customers, password reset,
wishlist, newsletter, contact form, shop details, and signed messages when something changes. Everything is set on one page
in WordPress. No code, and nothing to add to `wp-config.php`.

- [What you need](#what-you-need)
- [Install](#install)
- [Connect your storefront](#connect-your-storefront)
- [Call it from your storefront](#call-it-from-your-storefront)
- [The cart](#the-cart)
- [Webhooks](#webhooks)
- [Settings](#settings)
- [Security](#security)
- [On your own computer](#on-your-own-computer)
- [Filters, actions and constants](#filters-actions-and-constants)
- [Problems and fixes](#problems-and-fixes)
- [Work on the plugin](#work-on-the-plugin)

## What you need

| | Version | Tested with |
|---|---|---|
| WordPress | 6.0 or newer | 6.0, 6.8, 7.2 |
| PHP | 7.4 or newer | 7.4, 8.2, 8.5 |
| WooCommerce | 7.4 or newer | 7.4, 10.0, 11.4 |

- WooCommerce is needed for sign-up, cart, checkout, payments, delivery and webhooks. The rest works without it.
- A live site needs `https`: WooCommerce accepts its API keys over `https` only.
- Your storefront needs a server part, such as a Next.js route. The keys must never reach the browser.

## Install

1. Make the zip, in a copy of this repository:

   ```bash
   git archive --format=zip --prefix=headless-commerce-kit/ -o ../headless-commerce-kit.zip HEAD
   ```

2. In WordPress, go to **Plugins → Add New → Upload Plugin**, choose the zip, and activate it.

Don't use GitHub's own "Download ZIP". It names the folder after the branch, and WordPress would treat the next version as
another plugin.

## Connect your storefront

Open **Settings → Headless Commerce Kit → Connect**.

1. **Frontend URL:** the address of your storefront, such as `https://shop.example`. Add its `www` address, and any test
   address, under **Other allowed addresses**.
2. **Webhook URL:** where your storefront takes messages, such as `https://shop.example/api/webhooks`. Leave it empty if it
   has none.
3. Press **Save Changes**, then **Make the file**. You get a text with every address and key, ready for your storefront's
   `.env` file. The WooCommerce key in it is shown only once.
4. Start your storefront with it, and press **Send a test**. It should say "It works".

What is in the file:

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

## Call it from your storefront

Send two headers from your storefront's server:

- `X-Storefront-Key`: the storefront key. Without it the answer is `401`.
- `X-Visitor-IP`: the visitor's IP address. The limits for one visitor need it. Without it they don't count anybody.

```js
// On the server. The key must never reach the browser.
export async function signIn(username, password, visitorIp) {
  const response = await fetch(`${process.env.NEXT_PUBLIC_BASE_API_URL}/jwt-auth/v1/token`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-Storefront-Key': process.env.STOREFRONT_KEY,
      'X-Visitor-IP': visitorIp,
    },
    body: JSON.stringify({ username, password }),
  });
  const answer = await response.json();
  if (!response.ok) throw new Error(answer.message); // Written for customers: you can show it.
  return answer; // token, user_id, user_email, user_nicename, user_display_name
}
```

### Addresses

All start with `https://your-wordpress/wp-json`.

| Request | Send | Answer |
|---|---|---|
| `POST /jwt-auth/v1/token` | `username` (or email address), `password` | `token`, `user_id`, `user_email`, `user_nicename`, `user_display_name` |
| `POST /hck/v1/register` | `email`, `password` | Status `201`, and the same without `token` |
| `POST /wp/v2/users/forgot-password` | `email` | `success`, `message`. The same for an address without an account |
| `POST /wp/v2/users/reset-password` | `key` and `login` from the emailed link, `password` | `success`, `message` |
| `POST /wp/v2/subscribe`, or `/wc/v3/subscribe` | `email` | `success`, `message` |
| `POST /wc/v3/contact` | `name`, `email`, `comment`, and `phone` if you like | `success`, `message` |
| `GET /hck/v1/shop` | | See [Shop details](#shop-details) |
| `GET /hck/v1/wishlist/{customer}` | | See [Wishlist](#wishlist) |
| `POST /hck/v1/wishlist/{customer}/{product}` | | The same, with the product added |
| `DELETE /hck/v1/wishlist/{customer}/{product}` | | The same, without the product |

The `token` tells your storefront who signed in. It does not sign the customer in to WordPress's API. Keep it, or a session
of your own, in a cookie that scripts cannot read. PHP code can check a token with
`HeadlessCommerceKit\Jwt_Login::verify_token( $token )`.

### When something is wrong

```json
{ "code": "invalid_credentials", "message": "Invalid username or password.", "data": { "status": 403 } }
```

| Status | `code` |
|---|---|
| `400` | `missing_credentials`, `invalid_email`, `weak_password`, `missing_parameters`, `invalid_key`, `invalid_message`, `message_too_long`, `account_not_made` |
| `401` | `storefront_key_required` |
| `403` | `invalid_credentials`. Also for staff, who sign in at WordPress itself |
| `404` | `rest_no_route`: this feature is switched off. `customer_not_found`, `product_not_found` |
| `409` | `email_exists`, `wishlist_full` |
| `429` | `too_many_attempts`, `too_many_requests`, `too_many_messages` |
| `500`, `503` | `message_not_saved`, `woocommerce_missing` |

### Shop details

What a shop owner fills in once, in WordPress, and your storefront shows. The first part comes from the **Shop details** tab,
the rest from WooCommerce's settings for payments and shipping.

```json
{
  "name": "Lamp & Co",
  "phone": "+92 300 0000000",
  "email": "info@shop.example",
  "address": "1 Test Street\nLahore",
  "hours": "",
  "social": [{ "network": "instagram", "url": "https://www.instagram.com/shop.example" }],
  "payment_methods": [
    {
      "id": "bacs",
      "title": "Direct bank transfer",
      "description": "<p>Please use your order number as the reference.</p>",
      "instructions": "<p>Send us the receipt<br>\non WhatsApp.</p>",
      "accounts": [
        {
          "account_name": "Lamp & Co",
          "account_number": "0000000000",
          "bank_name": "Example Bank",
          "sort_code": "",
          "iban": "",
          "bic": ""
        }
      ]
    }
  ],
  "delivery": { "price": 250, "free_from": 10000 },
  "wishlist": true
}
```

- **What is not filled in is empty.** Skip it, instead of showing a label with nothing behind it.
- `payment_methods` holds the ways to pay that are switched on, in WooCommerce's order. `description` and `instructions` are
  HTML, without scripts. WooCommerce itself shows the description at checkout, and the instructions and bank accounts once the
  order is placed.
- `accounts` is only filled for bank transfer.
- `delivery` is what a flat rate costs in the shop's own country, and the order value from which it is free. It is `null` when
  WooCommerce has no fixed price, and `free_from` is `null` when delivery is never free.
- `network` is `facebook`, `instagram`, `tiktok`, `youtube`, `x` or `whatsapp`.
- `wishlist` says whether the wishlist is switched on. When it is `false`, don't show hearts and links to it.

### Wishlist

The products a signed-in customer saved for later. They are kept with the customer's account, so the list is the same on
every device. Every answer is the whole list, the newest first:

```json
[
  { "product_id": 24, "date_added": "2026-01-31T09:30:00Z" },
  { "product_id": 10, "date_added": "2026-01-28T17:05:12Z" }
]
```

- **Take `{customer}` from your own session, never from the browser.** It is the `user_id` that sign-in gave you. WordPress
  believes what your storefront says, so a customer id from the browser would open anybody's list. For the same reason these
  addresses always need the storefront key, even if you switch it off for the others.
- Get the products themselves from WooCommerce: `GET /wc/v3/products?include=24,10`.
- Adding a product twice, or removing one that is not on the list, is no error.
- A product that is taken out of the shop leaves the list, and comes back when you publish it again.
- `product_not_found` and `wishlist_full` have a `message` written for customers. You set how many products fit on a list on
  the Features tab: up to 100, as many as WooCommerce gives at a time.
- For a product with sizes, use the id of the product, not that of the size.

## The cart

The cart is WooCommerce's own [Store API](https://developer.woocommerce.com/docs/apis/store-api/), under
`/wp-json/wc/store/v1`. The browser calls it directly. This plugin lets the addresses on your list do that, and no others.

The first answer has two headers, `Cart-Token` and `Nonce`. Keep both, and send them along with every later call: the token is
the visitor's cart.

## Webhooks

When something changes, WordPress sends a message to your webhook URL, so your storefront can refresh what it keeps.

| `X-WC-Webhook-Topic` | When | Body |
|---|---|---|
| `product.created`, `product.updated`, `product.deleted` | A product changed, also when a sale changes its stock | WooCommerce's own |
| `product_category.created`, `product_category.updated`, `product_category.deleted` | A product category changed. For a new slug, `deleted` is sent for the old one too | `id`, `name`, `slug`, `parent`, `description`, `count` |
| `shop.updated` | A contact detail, a social link or the price of delivery changed, or the wishlist was switched on or off | `id`: always `0` |
| `headless_commerce_kit.test` | Somebody pressed **Send a test** | `id`: always `0` |

Every message is signed. Check that before you believe it:

```js
import { createHmac, timingSafeEqual } from 'node:crypto';

export async function POST(request) {
  const body = await request.text(); // The text as it came: parsed and written again, it no longer matches.
  const expected = createHmac('sha256', process.env.WEBHOOK_SECRET).update(body).digest();
  const given = Buffer.from(request.headers.get('x-wc-webhook-signature') ?? '', 'base64');
  if (given.length !== expected.length || !timingSafeEqual(given, expected)) {
    return new Response('Wrong signature', { status: 401 });
  }

  const topic = request.headers.get('x-wc-webhook-topic'); // Such as product.updated
  const { id } = JSON.parse(body);
  // Refresh what you keep about it.
  return new Response('ok');
}
```

Good to know:

- Category and shop messages are sent at once. **Product messages wait in WooCommerce's queue** and arrive within about a
  minute. The queue only moves when somebody visits WordPress or your storefront's cart, so on a quiet shop it can take longer.
- Changing a payment text or bank account sends no message. Ask for the shop details when you need them, and don't keep those.
- WooCommerce's first ping of a new webhook is not signed. You can refuse it.

## Settings

Under **Settings → Headless Commerce Kit**:

| Tab | What you set there |
|---|---|
| Connect | Addresses, keys, the settings file, webhooks, and development mode |
| Features | Switch sign-in, sign-up, password reset, wishlist, newsletter, contact form and shop details on or off |
| Shop details | Phone, email, address, opening hours, social links. Shows what WooCommerce says about payment and delivery |
| Emails | Your own welcome and password reset emails |
| Protection | How many attempts are allowed, and for how long an account is locked |
| Backend-only mode | Close WordPress's own public pages, and send visitors to your storefront. With **Product page** filled in, a product's link opens that product there |

**Product page** is the path of one product on your storefront, with `{id}` for its number or `{slug}` for its name in links, such as
`/product/{id}`. What comes after the `?` in a link, such as `utm_source`, goes along.

Newsletter, contact form and backend-only mode start switched off. The lists are under **Tools → Newsletter subscribers** and
**Tools → Contact messages**.

## Security

- All of the plugin's addresses need the storefront key. You can switch that off, but never for wishlists.
- Only the addresses on your list may read the API from a browser. A live site takes only `https` ones.
- Sign-in and password reset are for customers. Administrators and other staff use WordPress's own login.
- Wrong passwords lock an account's storefront login for a while, and one visitor can only try so often.
- Password reset gives the same answer whether or not an address has an account.
- Answers tell CDNs and cache plugins not to keep them. Tested with LiteSpeed Cache.

Found a security problem? Please don't open a public issue. Tell the [author](https://www.linkedin.com/in/m-suleman-khan/)
in private.

## On your own computer

Without `https`, WooCommerce refuses its API keys, and WordPress refuses to send webhooks to a port like `3000`. Switch on
**Development mode** on the Connect tab. It has no effect on a site with a public address, so it cannot be left on by mistake.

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

## Problems and fixes

| Problem | Fix |
|---|---|
| "This endpoint only answers the storefront" | The `X-Storefront-Key` header is missing or wrong |
| A CORS error in the browser | The exact address, with or without `www`, must be on the Connect tab. A live site takes only `https` |
| WooCommerce answers `401` to its own API key | Use `https`. On your own computer, switch on development mode |
| Every address answers `404` | Settings → Permalinks: choose anything except "Plain" |
| Messages don't arrive | Press **Send a test**: it says what is wrong. Then press Save, which switches on again what WooCommerce switched off |
| "Too many attempts" for real customers | Many people on one network count as one visitor. Raise the numbers on the Protection tab |
| Emails don't arrive | WordPress sends them. Set up an SMTP plugin, and send its test email |

## Work on the plugin

- `headless-commerce-kit.php` starts one class for each feature. They are in `includes/`, one file each.
- Follow the WordPress Coding Standards, and keep working on PHP 7.4. Install the checks once:

  ```bash
  composer global config allow-plugins.dealerdirect/phpcodesniffer-composer-installer true
  composer global require wp-coding-standards/wpcs "phpcompatibility/phpcompatibility-wp:^3.0@alpha" \
    "phpcompatibility/php-compatibility:^10.0@alpha" "phpcompatibility/phpcompatibility-paragonie:^2.0@alpha"
  ```

  Use these alpha versions: the older ones do not notice code that needs PHP 8. Then run both checks in this folder. They
  must find nothing:

  ```bash
  export PATH="$PATH:$(composer global config bin-dir --absolute 2>/dev/null)"
  phpcs --standard=WordPress --extensions=php .
  phpcs --standard=PHPCompatibilityWP --runtime-set testVersion 7.4- --extensions=php .
  ```

- For a new version, change it in three places: twice in `headless-commerce-kit.php`, and as "Stable tag" in `readme.txt`. Add
  what changed to the changelog there.
- `readme.txt` is the text for wordpress.org and WordPress's own plugin page. When behaviour changes, change both.

Deleting the plugin removes its settings and keys. Contact messages, newsletter subscribers, wishlists, and the API keys and
webhooks in WooCommerce stay. A customer's wishlist is deleted with their account.

## License

[GPL-2.0-or-later](LICENSE). Made by [M. Suleman](https://www.linkedin.com/in/m-suleman-khan/).
