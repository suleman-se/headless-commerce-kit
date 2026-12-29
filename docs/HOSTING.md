# Hosting

[Back to the start](../README.md)

[What you need](#what-you-need) · [What to set](#what-to-set) · [Move or back up](#move-or-back-up) · [On your own computer](#on-your-own-computer) · [Problems and fixes](#problems-and-fixes)

## What you need

| | Version | Tested with |
|---|---|---|
| WordPress | 6.0 or newer | 6.0, 6.8, 7.2 |
| PHP | 7.4 or newer | 7.4, 8.2, 8.5 |
| WooCommerce | 7.4 or newer | 7.4, 10.0, 11.4 |

- WooCommerce is needed for sign-up, cart, checkout, payments, delivery and webhooks. The rest works without it.
- A live site needs `https`: WooCommerce accepts its API keys over `https` only.
- WooCommerce sets more of its own: 11.4 needs WordPress 7.1. Give PHP 256 MB of memory: with 128 MB, WP-CLI stopped in our test.
- Your storefront needs a server part, such as a Next.js route. The keys must never reach the browser.

## What to set

The plugin needs nothing special, but the host around it has to be right:

| | What to set |
|---|---|
| Memory | `define( 'WP_MEMORY_LIMIT', '256M' );` in `wp-config.php` |
| Apache, LiteSpeed | The `.htaccess` file that **Settings → Permalinks → Save Changes** writes. It also passes on the `Authorization` header, without which WooCommerce refuses its API keys. If a host drops the header all the same: `CGIPassAuth On` |
| nginx | `try_files $uri $uri/ /index.php?$args;` in `location /`, and `client_max_body_size 32m;` for photos |
| CDN and cache plugins | They must not keep anything under `/wp-json/`. The plugin tells them so for its own answers, but the pages at `/wp/v2/pages` are WordPress's. In LiteSpeed Cache, switch **Cache REST API** off |
| Firewall | All requests of your storefront come from its server's one address. Don't let a limit for one visitor stop it |
| Queue | WooCommerce's messages about products move when somebody visits. On a quiet site, call `/wp-cron.php` every minute with a cron job |
| Email | An SMTP plugin, and the SPF and DKIM records of your mail service |
| Time zone | **Settings → General**. Planned products and sales, and the hour on orders, follow it |

**Permalinks:** on Apache, only the button **Save Changes** writes the `.htaccess` file. The command `wp rewrite` does not, and then every address of the API answers
`404`.

**With WP-CLI** you install the zip like this: `wp plugin install headless-commerce-kit.zip --activate`.

Your storefront's server must send the visitor's real address in `X-Visitor-IP`. Behind a proxy of your own, take it from a header that the proxy overwrites
(`proxy_set_header X-Forwarded-For $remote_addr;` in nginx), not from one the visitor can send along.

## Move or back up

**Move to another host or address:** settings, keys, wishlists, subscribers and messages are in WordPress's database.

```bash
wp db export shop.sql                      # On the old host. Copy wp-content/uploads too
wp db import shop.sql                      # On the new one, with the same plugins installed
wp search-replace 'https://old.example' 'https://new.example' --all-tables --skip-columns=guid
```

Then save the permalinks, correct the addresses on the **Connect** tab, press **Make the file**, give it to your storefront, and press **Send a test**.

**Back up** the database and `wp-content/uploads` every day.

## On your own computer

Without `https`, WooCommerce refuses its API keys, and WordPress refuses to send webhooks to a port like `3000`. Switch on
**Development mode** on the Connect tab. It has no effect on a site with a public address, so it cannot be left on by mistake.

## Problems and fixes

| Problem | Fix |
|---|---|
| "This endpoint only answers the storefront" | The `X-Storefront-Key` header is missing or wrong |
| A CORS error in the browser | The exact address, with or without `www`, must be on the Connect tab. A live site takes only `https` |
| WooCommerce answers `401` to its own API key | Use `https`. On your own computer, switch on development mode |
| Every address answers `404` | Settings → Permalinks: choose anything except "Plain", and press **Save Changes**. On nginx, see [What to set](#what-to-set) |
| "Sorry, you cannot list resources" with a right key | The server drops the `Authorization` header. See [What to set](#what-to-set) |
| "Allowed memory size exhausted" | WooCommerce needs more memory. See [What to set](#what-to-set) |
| A changed page still shows the old text | A cache keeps `/wp-json/wp/v2/pages`. See [What to set](#what-to-set) |
| Messages don't arrive | Press **Send a test**: it says what is wrong. Then press Save, which switches on again what WooCommerce switched off |
| "Too many attempts" for real customers | Many people on one network count as one visitor. Raise the numbers on the Protection tab |
| Emails don't arrive | WordPress sends them. Set up an SMTP plugin, and send its test email |
