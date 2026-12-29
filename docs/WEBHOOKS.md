# Webhooks

[Back to the start](../README.md)

When something changes, WordPress sends a message to your webhook URL, so your storefront can refresh what it keeps.

| `X-WC-Webhook-Topic` | When | Body |
|---|---|---|
| `product.created`, `product.updated`, `product.deleted` | A product changed, also when a sale changes its stock, or a scheduled product is published | WooCommerce's own. `deleted` has only the `id`. For a size or colour, `id` is its own and `parent_id` the product's |
| `product_category.created`, `product_category.updated`, `product_category.deleted` | A product category changed, also when only its picture did. For a new slug, `deleted` is sent for the old one too | `id`, `name`, `slug`, `parent`, `description`, `count` |
| `product_attribute.updated` | The choices of an attribute changed, such as the name of a colour or the order of the sizes | `id`, and `slug` such as `color` |
| `page.updated` | A published page changed, appeared or is gone. For a new slug, it is sent for the old one too | `id`, `slug` |
| `shop.updated` | Something in the [shop details](API.md#shop-details) changed: a setting, a menu, the name, the currency, the price of delivery, the description of the logo. Also when a page, product or category in a menu gets another name | `id`: always `0` |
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

- Category, attribute, page and shop messages are sent at once. **Product messages wait in WooCommerce's queue** and arrive within about a
  minute. The queue only moves when somebody visits WordPress or your storefront's cart, so on a quiet shop it can take longer.
- Changing a payment text or bank account sends no message. Ask for the shop details when you need them, and don't keep those.
- WooCommerce's first ping of a new webhook is not signed. You can refuse it.
