<p align="center">
  <img src="docs/images/banner.webp" width="100%" alt="A heading typed in WordPress on the left, and the same heading in the Lamp & Co shop on the right">
</p>

# Headless Commerce Kit

**WordPress is the back office. The shop is yours to build.** This plugin turns WordPress and WooCommerce into the backend of a storefront made with Next.js,
React, Vue or anything else that can make a web request.

[Install](#install) · [Connect](#connect) · [Every feature, step by step](docs/GUIDE.md) · [What is new](CHANGELOG.md)

WordPress 6.0+ · WooCommerce 7.4+ · PHP 7.4+ · GPL-2.0-or-later

## What it adds

WooCommerce's own API covers products, orders and the cart. A shop needs more than that:

| For customers | For the shop's team | For whoever builds the storefront |
|---|---|---|
| Sign-up, sign-in and password reset | The shop's texts, logo, pictures, home page and menus, typed in WordPress | One request that returns all of it: [`GET /hck/v1/shop`](docs/API.md#shop-details) |
| A wishlist that follows them to every device | Lists of subscribers and contact messages, and emails in the shop's own words | [Signed messages](docs/WEBHOOKS.md) when a product, category, page or setting changes |
| Newsletter and contact form | Switches for every feature | A finished `.env` file with every address and key, at the press of a button |
| Error messages a person can understand | Links in WordPress that open the real shop | Limits against guessed passwords and spam |

<table>
  <tr>
    <td width="50%"><img src="docs/images/connect.webp" alt="The Connect tab: address of the storefront, webhook URL, a button to send a test"></td>
    <td width="50%"><img src="docs/images/features.webp" alt="The Features tab: a checkbox for sign-in, sign-up, password reset, wishlist, newsletter and contact form"></td>
  </tr>
  <tr>
    <td valign="top"><b>Connect once.</b> Two addresses, <b>Make the file</b>, <b>Send a test</b>. It says whether it works.</td>
    <td valign="top"><b>Switch on what you use.</b> The rest is off, and its address answers nobody.</td>
  </tr>
</table>

Everything is set on one page in WordPress. No code, and nothing to add to `wp-config.php`.

## Install

You need WordPress 6.0, PHP 7.4 and WooCommerce 7.4, or newer. A live site needs `https`, and your storefront needs a server part, such as a Next.js route: the keys
must never reach the browser.

1. Make the zip, in a copy of this repository. GitHub's own "Download ZIP" names the folder after the branch, and WordPress would
   treat the next version as another plugin.

   ```bash
   git archive --format=zip --prefix=headless-commerce-kit/ -o ../headless-commerce-kit.zip HEAD
   ```

2. In WordPress, go to **Plugins → Add New → Upload Plugin**, choose the zip, and activate it.
3. Go to **Settings → Permalinks**, choose anything except "Plain", and press **Save Changes**, even if it is chosen already. Without this, the API can answer `404`.

## Connect

Open **Settings → Headless Commerce Kit → Connect**.

1. **Frontend URL:** the address of your storefront. Its `www` address, and any test address, go under **Other allowed addresses**. **Webhook URL:** where it takes
   messages, such as `https://shop.example/api/webhooks`. Leave it empty if it has none.
2. Press **Save Changes**, then **Make the file**. You get [every address and key](docs/SETTINGS.md#the-settings-file) for your storefront's `.env` file. The WooCommerce key in it is shown
   only once.
3. Start your storefront with it, and press **Send a test**. It should say "It works".

Then ask WordPress for the shop, from your storefront's server:

```js
const response = await fetch(`${process.env.NEXT_PUBLIC_BASE_API_URL}/hck/v1/shop`, {
  headers: { 'X-Storefront-Key': process.env.STOREFRONT_KEY },
});
const shop = await response.json(); // Name, logo, menus, home page, texts, ways to pay, currency
```

## Read on

| You want to | Page |
|---|---|
| Use the plugin, without technical knowledge | [Every feature, step by step](docs/GUIDE.md) |
| Sign customers in, show the shop's texts, keep a wishlist | [Call it from your storefront](docs/API.md) |
| Refresh your storefront when something changes | [Webhooks](docs/WEBHOOKS.md) |
| Look up a setting, a key or a filter | [Settings, keys and filters](docs/SETTINGS.md) |
| Set up the server, move, back up, or fix a problem | [Hosting](docs/HOSTING.md) |
| Change the plugin itself | [Work on the plugin](docs/DEVELOPMENT.md) |

## Security

- All of the plugin's addresses need the storefront key. You can switch that off, but never for wishlists.
- Only the addresses on your list may read the API from a browser. A live site takes only `https` ones.
- Sign-in and password reset are for customers. Administrators and other staff use WordPress's own login.
- Wrong passwords lock an account's storefront login for a while, and one visitor can only try so often.
- Password reset gives the same answer whether or not an address has an account.
- Answers tell CDNs and cache plugins not to keep them. Tested with LiteSpeed Cache.

Found a security problem? Please don't open a public issue. Tell the [author](https://www.linkedin.com/in/m-suleman-khan/)
in private.

## License

[GPL-2.0-or-later](LICENSE). Made by [M. Suleman](https://www.linkedin.com/in/m-suleman-khan/).
