# formhint for WooCommerce

Address autocomplete and checkout checks for WooCommerce, powered by [formhint](https://formhint.com/).

As customers type their street, formhint suggests matching streets with their postcode and town. A pick fills the postcode, the city and the state. Once the email's @ is typed, the usual mailbox services are offered. When a customer leaves a field, a short note points out a mistyped city, street, postcode, email domain or name, with the fix one click away, and a phone number the country doesn't have or a name that looks like keyboard mash. Notes never change what the customer typed and never block an order.

It works with the **block checkout**, the **classic checkout** and the address forms under **My account**, and adds no fields of its own.

![Street suggestions in the block checkout](.wordpress-org/screenshot-1.png)

## Requirements

- WordPress 6.5 or later
- WooCommerce 9.0 or later
- PHP 7.4 or later
- A free formhint API key from [formhint.com](https://formhint.com/register/), with your shop's domain added to it

## Installation

1. Install **formhint** from Plugins → Add New, or download the zip from the [latest release](https://github.com/formhint/formhint-woocommerce/releases/latest) and upload it.
2. Go to WooCommerce → Settings → Integration → formhint and paste your API key.
3. Open your checkout and type the start of a street.

## How it works

On the checkout and the account address pages, the plugin loads its own copy of the formhint widget ([`assets/js/formhint-widget.min.js`](assets/js/formhint-widget.min.js), or the readable [`formhint-widget.js`](assets/js/formhint-widget.js) with `SCRIPT_DEBUG`) and [`assets/js/formhint-woocommerce.js`](assets/js/formhint-woocommerce.js), which attaches the widget to WooCommerce's fields by CSS selector:

| Form | Street field | Country from |
| --- | --- | --- |
| Classic checkout and My account | `#billing_address_1`, `#shipping_address_1` | `#billing_country`, `#shipping_country` (selectWoo) |
| Block checkout | `#billing-address_1`, `#shipping-address_1` | `#billing-country`, `#shipping-country`, else the `wc/store/cart` data store |

The script attaches a form again when WooCommerce redraws its fields (the block checkout renders them with React, and the classic checkout swaps the state field when the country changes). When the country changes, the suggestions follow it. Values the widget fills go through the input's native value setter, so the block checkout's React state takes them like typed text.

WordPress.org wants a plugin's JavaScript in the plugin, so the widget is not loaded from `api.formhint.com/widget.js` as on other sites: the plugin passes it the API's address (`api`). For the same reason the small formhint.com link under the suggestions (the widget's `credit` option) is off until the shop turns it on in the settings ("Link").

The shop's server never contacts formhint. The customer's browser talks to `api.formhint.com` directly, with the shop's publishable key, which works only on the domains added to it. What is sent, and when, is listed under [External services](readme.txt) in `readme.txt`.

## Hooks

### `formhint_woocommerce_forms`

The forms the widget attaches to. Each one is an array of CSS selectors: `street`, `number`, `zip`, `city`, `state` and `country`, plus the fields checked when left: `name`, `firstName`, `lastName`, `company`, `email` and `phone`. `id` names the form. `store` (`billing` or `shipping`) reads the block checkout's country from its data store.

A separate house number field:

```php
add_filter( 'formhint_woocommerce_forms', function ( $forms ) {
	foreach ( $forms as &$form ) {
		if ( 'classic-billing' === $form['id'] ) {
			$form['number'] = '#billing_house_number';
		}
	}
	return $forms;
} );
```

### `formhint_api_origin`

The formhint server the widget sends its requests to, `https://api.formhint.com` by default. Point it at a self-hosted server. A server that allows your shop's domain needs no key.

```php
add_filter( 'formhint_api_origin', fn () => 'https://formhint.example.com' );
```

### `formhint_enqueue`

Whether the current page gets the scripts. By default, the checkout and the account address pages do, as turned on in the settings.

### Styling

The suggestion list follows `--formhint-bg`, `--formhint-color`, `--formhint-border`, `--formhint-active`, `--formhint-divider`, `--formhint-radius` and `--formhint-font-size`. A note is a `.formhint-warning` element right after its field, and the field gets `.formhint-has-warning`.

## Development

```sh
composer install
composer lint        # WordPress Coding Standards and PHP compatibility (7.4+)
```

The widget in `assets/js/` is built from the formhint repository's `widget_src/`, where this plugin lives in `plugins/woocommerce/`. After a widget change, build it again and commit both files:

```sh
scripts/vendor-widget.sh     # or FORMHINT_REPO=/path/to/formhint scripts/vendor-widget.sh
```

[Plugin Check](https://wordpress.org/plugins/plugin-check/) must pass on the plugin as WordPress.org gets it, without the files in [`.distignore`](.distignore):

```sh
mkdir -p build && rsync -a --exclude-from=.distignore ./ build/formhint/
wp plugin check /path/to/build/formhint --include-experimental
```

CI runs both on every push and pull request (`.github/workflows/ci.yml`).

## Submitting to WordPress.org

WordPress.org makes the plugin's slug from `Plugin Name` in `formhint.php`, and the slug never changes after approval. The folder, the main file, the text domain and the deploy workflow all expect `formhint`, so `Plugin Name` and the readme's first line stay `formhint` until the plugin is approved: a longer name gives a longer slug, and Plugin Check then reports every string as a text domain mismatch. The display name can be made longer in a later release, in both places at once.

`Contributors` in `readme.txt` lists WordPress.org usernames: the account that submits the plugin must be one of them.

## Translations

`languages/formhint-*.po` translate the notes customers see; the settings page is in English. WordPress 6.8 or later reads them from the plugin, and a language pack from [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/formhint/) goes before them.

## Releasing

1. Run `scripts/vendor-widget.sh` if the widget changed since the last release.
2. Set the new version in the `Version` header and `FORMHINT_VERSION` in `formhint.php`, and in `Stable tag` in `readme.txt`. Add a changelog entry to `readme.txt`.
3. Regenerate the translation template: `wp i18n make-pot . languages/formhint.pot`. When a note's text changed, change it in `languages/formhint-*.po` too and run `wp i18n make-mo languages`.
4. Publish a GitHub release whose tag is the version, such as `1.0.1`. The deploy workflow checks that the three versions match, commits the plugin to WordPress.org's SVN and attaches the zip to the release.

The workflows need the secrets `SVN_USERNAME` and `SVN_PASSWORD` (a WordPress.org account with commit access to the plugin) in the `wordpress.org` environment. A push to `readme.txt` or `.wordpress-org/` updates the directory page without a release.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
