# Call it from your storefront

[Back to the start](../README.md)

Every address the plugin adds, what to send, and what comes back.

[Addresses](#addresses) · [When something is wrong](#when-something-is-wrong) · [Shop details](#shop-details) · [Pages](#pages) · [Wishlist](#wishlist) · [The cart](#the-cart)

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

## Addresses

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

## When something is wrong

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

## Shop details

What a shop owner fills in once, in WordPress, and your storefront shows: name, logo, menus, home page, texts, contact details and
prices. So none of it has to be in your storefront's code.

```json
{
  "name": "Lamp & Co",
  "tagline": "Light for every room",
  "logo": { "url": "https://cms.shop.example/logo.png", "width": 600, "height": 200, "alt": "Lamp & Co" },
  "icon": "https://cms.shop.example/icon-192x192.png",
  "share_image": null,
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
  "bank_coupon": "",
  "delivery": { "price": 250, "free_from": 10000 },
  "currency": { "code": "PKR", "position": "left_space", "thousand_separator": ",", "decimal_separator": ".", "decimals": 0 },
  "country": { "code": "PK", "name": "Pakistan", "states": [{ "code": "PB", "name": "Punjab" }] },
  "placeholder": "https://cms.shop.example/placeholder.webp",
  "menus": {
    "header": [
      {
        "label": "Lamps",
        "type": "category",
        "slug": "lamps",
        "url": "",
        "new_tab": false,
        "items": []
      }
    ],
    "footer": []
  },
  "shop_pages": ["shop", "cart", "checkout", "my-account"],
  "filters": ["color", "size"],
  "home": {
    "heading": "Light up your home",
    "subheading": "",
    "text": "",
    "button": { "label": "See all lamps", "link": "/products" },
    "slides": [
      {
        "image": { "url": "https://cms.shop.example/desk.jpg", "width": 1200, "height": 800, "alt": "A desk lamp" },
        "title": "Desk lamps",
        "text": "",
        "link": "/lamps"
      }
    ],
    "categories": { "heading": "", "text": "", "slugs": ["lamps"] },
    "products": { "heading": "New", "text": "", "show": "newest", "count": 4 },
    "seo": { "title": "", "text": "" }
  },
  "texts": {
    "footer": "",
    "footer_note": "{year} {site}. All rights reserved.",
    "newsletter_heading": "",
    "newsletter_text": "",
    "product_note": ""
  },
  "wishlist": true,
  "newsletter": false,
  "contact": false,
  "signup": true
}
```

- **What is not filled in is empty**, or `null` for a picture. Skip it, instead of showing a label with nothing behind it.
- `name`, `tagline` and `icon` are WordPress's own, from **Settings → General**.
- `logo` is the one on the Shop details tab, or else the theme's.
- `menus` are made under **Appearance → Menus**, and ticked for the top or the bottom of the storefront. `type` says what an entry
  leads to: `page`, `category` or `product` with a `slug`, `shop`, `cart`, `checkout` or `account` for WooCommerce's own pages, or
  `link` with a `url` as it was typed. `items` holds what is below it.
- `shop_pages` are the pages WooCommerce made for itself. Leave them out when you list or show the pages of WordPress: your storefront
  has its own cart and checkout.
- `filters` are the product attributes by which customers may filter. A shop can have others, such as a supplier, that only it should see.
- `home.products.show` is `newest`, `featured`, `sale`, `popular` or `none`.
- `home.seo` is the title and text of the home page in search engines.
- `texts.footer_note` can hold `{year}` and `{site}`. Your storefront fills them in, so the year is right in a kept copy too.
- `currency` and `country` are from **WooCommerce → Settings → General**. `states` are WooCommerce's codes: send them in an address, so
  that delivery and tax by region work. It is empty for a country without them.
- `placeholder` is WooCommerce's picture for products without one.
- `bank_coupon` is the code of a WooCommerce coupon your storefront applies when a customer pays by bank transfer.
- `payment_methods` holds the ways to pay that are switched on, in WooCommerce's order. `description` and `instructions` are
  HTML, without scripts. WooCommerce itself shows the description at checkout, and the instructions and bank accounts once the
  order is placed.
- `accounts` is only filled for bank transfer.
- `delivery` is what a flat rate costs in the shop's own country, and the order value from which it is free. It is `null` when
  WooCommerce has no fixed price, and `free_from` is `null` when delivery is never free.
- `network` is `facebook`, `instagram`, `tiktok`, `youtube`, `x` or `whatsapp`.
- `wishlist`, `newsletter`, `contact` and `signup` say whether a feature is switched on. When one is `false`, don't show it.
- A large answer can be made smaller: `?_fields=payment_methods` gives only that part.

## Pages

Texts such as "About us" are WordPress's own pages: `GET /wp/v2/pages?slug=about`. The plugin gives pages the **Excerpt** field, which
you can use as the text for search engines, and sends `page.updated` when one changes.

## Wishlist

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
