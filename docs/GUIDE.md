# Every feature, step by step

For people who use this plugin for the first time. Each part says what a feature does, how to switch it on, how to see that it works, and what to do if
it doesn't. You need no code for any of it.

Building the storefront? The addresses and answers are in [Call it from your storefront](API.md), the messages in [Webhooks](WEBHOOKS.md).

- [The idea](#the-idea)
- [Install it](#install-it)
- [Connect your storefront](#connect-your-storefront)
- [Sign-in](#sign-in)
- [Sign-up](#sign-up)
- [Password reset](#password-reset)
- [Wishlist](#wishlist)
- [Newsletter](#newsletter)
- [Contact form](#contact-form)
- [Shop details](#shop-details)
- [Home page](#home-page)
- [Menus](#menus)
- [Pages](#pages)
- [Texts](#texts)
- [Filters](#filters)
- [Emails](#emails)
- [Updates to your storefront](#updates-to-your-storefront)
- [Protection](#protection)
- [Backend-only mode](#backend-only-mode)
- [Development mode](#development-mode)
- [New keys](#new-keys)
- [Update, move and remove the plugin](#update-move-and-remove-the-plugin)

## The idea

Your shop has two parts:

- **WordPress with WooCommerce** keeps products, orders, customers and texts. You and your staff work here.
- **The storefront** is the website customers see. It gets everything from WordPress.

This plugin connects the two. **All its settings are on one page: Settings → Headless Commerce Kit.** The page has eight tabs, and each tab has its
own **Save Changes** button. Save before you open another tab.

Two rules hold everywhere:

- **What you leave empty is not shown** to customers.
- **What you switch off is gone.** The storefront is told, and can hide it.

## Install it

1. Get the plugin's zip file. If you have the code instead: [make the zip](../README.md#install).
2. In WordPress, open **Plugins → Add Plugin → Upload Plugin**.
3. Choose the zip, press **Install Now**, then **Activate**.
4. Open **Settings → Headless Commerce Kit**.

**Yellow boxes at the top of the page** say what is still missing, such as "No way to pay is switched on". They go away when it is done.

**Also check:** Settings → Permalinks. Anything but "Plain" is right. Press **Save Changes** there once, even if you change nothing: on many hosts only this
switches on the addresses that the storefront calls.

## Connect your storefront

1. Open the tab **Connect**.
2. **Frontend URL:** the address customers visit, such as `https://shop.example`.
3. **Other allowed addresses:** the same with `www`, and a test address if you have one. One per line.
4. **Webhook URL:** the page of your storefront that takes messages. Whoever built it knows it, such as `https://shop.example/api/webhooks`.
5. Press **Save Changes**.
6. Press **Make the file**, then **Copy**. Give this text to whoever runs the storefront, over a safe way such as a password manager, never in a chat.
   It holds the keys to your shop, and is shown only once.
7. When the storefront runs with it, press **Send a test**.

**It works when** the test says "It works".

**It doesn't?** The message says why. Mostly the storefront has not been started again with the new file, or an address has `www` on one side only.

## Sign-in

Customers sign in on your storefront with their email address or user name.

1. Tab **Features → Login:** on. It is on from the start.
2. Try it on your storefront, with a customer's account.

**Good to know**

- Your own administrator account is refused there, on purpose. Staff use WordPress's own login.
- After five wrong passwords an account is locked for 15 minutes. You can change both numbers under [Protection](#protection).

## Sign-up

Visitors make their own customer account.

1. Tab **Features → Sign-up:** on. It is on from the start.
2. Make an account on your storefront. The new customer is in WordPress under **Users**.

WooCommerce sends the welcome email: **WooCommerce → Settings → Emails → New account**.

## Password reset

Customers who forgot their password get a link by email, and choose a new one.

1. Tab **Features → Password reset:** on. It is on from the start.
2. **Password reset page:** leave it empty if your storefront's page is at `/reset-password`. Else enter its address.
3. Try it with an account of your own.

**No email?** WordPress has to be able to send emails. Install an SMTP plugin, such as WP Mail SMTP, and send its test email.

**The same message for every address** is on purpose. Otherwise anyone could find out who has an account with you.

## Wishlist

Signed-in customers save products for later. The list is kept with their account, so it is the same on their phone and computer. You need no other wishlist
plugin.

1. Tab **Features → Wishlist:** on. It is on from the start.
2. **Products on one wishlist:** how many a customer can save, up to 100.
3. Sign in on your storefront as a customer, and save a product.

A product you take out of the shop leaves the lists. When you publish it again, it is back on them.

## Newsletter

Collects email addresses. It starts switched off.

1. Tab **Features → Newsletter:** on. **Save Changes.**
2. Tab **Emails:** write the welcome email, or leave the fields empty to use the grey text. Switch it off with **Welcome new subscribers**.
3. Sign up on your storefront with your own address.

The list is under **Tools → Newsletter subscribers**. **Download as CSV** gives you a file for a mailing service. **Remove** takes somebody off the list.

The plugin collects the addresses. Newsletters themselves are sent with a mailing service.

## Contact form

Visitors write to you. It starts switched off.

1. Tab **Features → Contact form:** on.
2. **Send contact messages to:** your email address. **Save Changes.**
3. Send yourself a message from your storefront.

Every message is also kept under **Tools → Contact messages**, so nothing is lost when an email doesn't arrive. **Reply** to the email writes to the
visitor.

## Shop details

What a shop has once: logo, phone, address, opening hours.

1. Tab **Shop details**.
2. **Logo** and **Picture for shared links:** press **Choose a picture**. The second one shows when somebody shares your shop on WhatsApp or Facebook.
3. Fill in **Phone**, **Email**, **Address** and **Opening hours**. Each line you type is a line in the shop.
4. **Social links:** the full address of your page. For WhatsApp, the number with the country code, such as `+92 300 0000000`.
5. **Coupon for bank transfer:** the code of a coupon you made in WooCommerce. Customers who pay by bank transfer get it by itself. Empty: no
   discount.
6. **Save Changes.**

This tab also shows what comes from WordPress and WooCommerce, with a link to where you change it: the shop's name, ways to pay, what delivery costs,
country and prices.

## Home page

1. Tab **Home page**.
2. **Top of the page:** heading, second line, text, the text on the button, and what the button opens.
3. **Pictures:** press **Add a picture**. Give it a title, a text and a link if you like. **Move up** changes the order.
4. **Categories:** tick those to show. Their names, texts and pictures come from **Products → Categories**.
5. **Products:** the newest, featured ones, those on sale, the most sold, or none. A featured product has a star in the list of products.
6. **In search engines:** the title and text Google shows.
7. **Save Changes**, and reload your storefront.

## Menus

1. Open **Appearance → Menus**. The tab **Texts and menus** has a link to it.
2. Make a menu, and add pages, product categories or **Custom Links**.
3. Under the menu, tick **Storefront: top of every page** or **Storefront: bottom of every page**.
4. **Save Menu.**

For a page that only your storefront has, use a custom link that starts with a slash, such as `/track-order`.

**The menu doesn't show?** Its place is not ticked.

## Pages

Texts such as "About us" are WordPress's own pages: **Pages → Add Page**. Write, publish, and put the page into a menu. The page's **Excerpt** is its text in search
engines: the plugin adds this field.

## Texts

Tab **Texts and menus:**

- **About your shop** and **Last line** stand at the bottom of every page. `{year}` and `{site}` fill themselves in.
- **Newsletter:** heading and text beside the field.
- **Every product → Note:** one text for all products, such as that colours can look different on a screen.

## Filters

Customers narrow the products down by colour, size and so on.

1. Make the attributes in WooCommerce: **Products → Attributes**. Choose them in your products.
2. Tab **Texts and menus → Filters:** tick those customers may use. Leave out what only you should see, such as a supplier.
3. **Save Changes.**

## Emails

Tab **Emails:** your own words for the newsletter's welcome and for the password reset. An empty field uses the grey text. `{email}`, `{name}`, `{site}` and
`{link}` fill themselves in.

Emails about orders and new accounts are WooCommerce's: **WooCommerce → Settings → Emails**.

## Updates to your storefront

When you change a product, a category, a page or a text, WordPress tells your storefront, so customers see it at once.

1. Tab **Connect → Webhook URL:** filled in.
2. **Product changes** and **Category changes:** on.
3. **Save Changes**, then **Send a test**.

Texts, menus, pages and categories arrive at once. **Products take about a minute**, because WooCommerce puts them in a queue.

**Changes don't arrive?**

1. Press **Send a test**. It says what is wrong.
2. Press **Save Changes** again. WooCommerce switches a webhook off after several failures, and saving switches it on.
3. If only products are late: the queue moves when somebody visits. On a quiet shop, ask your host for a cron job that calls
   `https://your-wordpress/wp-cron.php` every minute.

## Protection

Tab **Protection.** The numbers are right for most shops.

| Setting | What it does |
|---|---|
| Storefront key | Only your storefront can use sign-in, sign-up and the other features. **Leave it on** |
| Customers only | Staff accounts can't sign in through the storefront. **Leave it on** |
| Wrong passwords allowed, Locked for | How often one account may guess, and how long it waits then |
| Password reset emails, Contact messages | How many per hour for one address |
| How often for one visitor | Stops one person who tries many accounts |
| Shortest new password | At least 8 is good |
| Login token valid for | After how many days a sign-in ends |

**Real customers read "Too many attempts"?** Many people on one network, such as an office, count as one visitor. Raise the numbers under **How often for one visitor**.

**A customer is locked out?** They wait until the time is over, or reset their password.

## Backend-only mode

WordPress has public pages of its own. With a storefront nobody should see them, and Google should not list your shop twice. It starts switched
off.

1. Tab **Backend-only mode → Backend-only mode:** on.
2. **Redirect:** on. Visitors then go to your storefront, not to an error page.
3. **Product page, Category page, Text page:** where your storefront shows them, such as `/product/{slug}`. Then **View** in WordPress opens the same thing
   on the storefront.
4. **Save Changes.** Open WordPress's address in a private window: you land on your storefront.

You can still sign in at `/wp-admin`. The options for security and speed below it apply only while this mode is on.

**It still goes to the old place?** Your browser remembers it. Try a private window.

## Development mode

Only for a WordPress on your own computer, where there is no `https`. Tab **Connect → Development mode**. On a site with a public address it has no effect, so it can't
be left on by mistake.

## New keys

When somebody who should not have seen a key: make a new one. Tab **Connect → Keys → Make a new one**.

| Key | What happens until the storefront has the new one |
|---|---|
| Storefront key | Nobody can sign in, sign up or reset a password |
| Webhook secret | Changes don't arrive |
| Login signing key | Nothing to pass on. Login tokens from before stop working |
| WooCommerce's API key | Press **Make the file**: it holds a new one. Then revoke the old one in **WooCommerce → Settings → Advanced → REST API** |

## Update, move and remove the plugin

**Update:** upload the new zip under **Plugins → Add Plugin → Upload Plugin**, and choose **Replace current with uploaded**. All settings and keys stay. What is
new: [CHANGELOG](../CHANGELOG.md).

**Move to another host:** the settings, keys, lists and messages are in WordPress's database, so they come along with it. If an address changes:

1. Correct the addresses on the tab **Connect**, and press **Save Changes**.
2. Press **Make the file**, and give the new text to the storefront.
3. Press **Send a test**.

**Remove:** deactivate it, and the storefront can't sign customers in any more. Deleting it removes its settings and keys. Contact messages, subscribers,
wishlists, and the API keys and webhooks in WooCommerce stay.
