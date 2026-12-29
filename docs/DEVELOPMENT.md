# Work on the plugin

[Back to the start](../README.md)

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
  what changed to the changelog there, and to `CHANGELOG.md` with the date. Then tag it, such as `v1.5.1`.
- `readme.txt` is the text for wordpress.org and WordPress's own plugin page. When behaviour changes, change it, the page in `docs/` that describes it, and [the guide](GUIDE.md).

Deleting the plugin removes its settings and keys. Contact messages, newsletter subscribers, wishlists, and the API keys and
webhooks in WooCommerce stay. A customer's wishlist is deleted with their account.
