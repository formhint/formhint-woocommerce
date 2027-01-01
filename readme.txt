=== formhint ===
Contributors: formhint
Tags: address autocomplete, checkout, address validation, postcode lookup, email validation
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Address suggestions at checkout as customers type, with one-click fixes for typing slips in the address, the email and the name.

== Description ==

formhint makes the WooCommerce checkout quicker to fill in and its addresses more reliable. Customers type the start of their street, pick the right one from a list, and the postcode, the city and the state are filled in for them. Fewer typing mistakes mean fewer parcels returned for a wrong address.

The plugin adds no fields and doesn't change your checkout's layout. It works with the fields WooCommerce already has, in the **classic checkout**, the **block checkout** and the address forms under **My account**.

= Address suggestions =

* **Street first.** The street field suggests streets as the customer types, with their postcode and town. Picking one fills the postcode, the city and the state.
* **The whole address in one go.** `main st springfield 12` finds the street in that town with its house number.
* **Postcode lookup.** A postcode typed into the postcode field suggests its towns.
* **Forgiving.** Missing accents, abbreviations (`St.`, `Nám.`) and word order don't matter.
* **Follows the country.** The country picked in the form decides where streets are searched and how the address is written (house number first in the US, the UK, France and others).
* **States and provinces.** Where WooCommerce shows a list of states, the right one is selected.
* **Email domains.** Once the @ is typed, the email field offers gmail.com and the usual mailbox services of the country.

= Checks that never block an order =

When the customer leaves a field, formhint checks it and, if something looks wrong, shows a short note under it. What the customer typed is never changed, and the order can always be placed.

* **Address:** the street, house number, postcode and city don't fit together. A city or street with a typing slip, or a postcode that doesn't match, comes with the right one a click away.
* **Email:** a mistyped domain (`gmial.com`, `gmail,con`), with the right one a click away. Also addresses whose domain can't receive mail, and optionally throwaway mailboxes.
* **Phone:** a number that the country's numbering plan doesn't have.
* **Names and company:** a typing slip in a name, with the right one a click away (in ten European countries). Also keyboard mash, test orders and placeholder names (`asdf`, `Test Test`, `John Doe`).

Every check can be turned off on the settings page.

= Free service =

formhint is a hosted service. Create a free account at [formhint.com](https://formhint.com/register/) to get an API key and add your shop's domain to it. Each key has a daily allowance of calls, shown in your account.

The address data covers the whole world, and its detail depends on the country.

= For developers =

* `formhint_woocommerce_forms` filters the forms the widget attaches to: CSS selectors for each form's fields. Add a `number` selector for a separate house number field, or a form of your own.
* `formhint_api_origin` points the plugin at a self-hosted formhint server.
* `formhint_enqueue` decides which pages get the scripts.
* The widget comes with the plugin: `assets/js/formhint-widget.min.js` is the copy pages load, and `assets/js/formhint-widget.js` is the same code unminified and readable, loaded instead when `SCRIPT_DEBUG` is on.
* The suggestion list follows the CSS variables `--formhint-bg`, `--formhint-color`, `--formhint-border`, `--formhint-active`, `--formhint-divider`, `--formhint-radius` and `--formhint-font-size`. A note is an element with the class `formhint-warning`, right after its field.

The plugin's source code is on [GitHub](https://github.com/formhint/formhint-woocommerce). Full documentation of the widget and the API is at [formhint.com/docs](https://formhint.com/docs/).

== External services ==

This plugin connects to **formhint** (formhint.com), an address suggestion and form checking service run by the plugin's author. The plugin is a client of the service and does nothing without it.

The plugin carries the formhint widget script itself and loads no code from elsewhere. Once you have saved an API key, the widget runs on the checkout page and on the address forms under My account. As the customer uses the form, the customer's browser sends the following to `https://api.formhint.com`, together with your shop's API key, and only for the checks turned on in the settings:

* **While typing in the street, postcode or city field:** the text typed in those fields and the form's country, to find matching streets, towns and house numbers. When the customer picks an address or leaves the fields, the address is sent to check that its parts fit together.
* **When the customer leaves the email field:** the email address. The list of mailbox services under the field is made in the browser and sends nothing. The service asks the DNS whether its domain can receive mail. The part before the @ is not sent anywhere else.
* **When the customer leaves the phone field:** the phone number and the form's country.
* **When the customer leaves a name or company field:** the first name, last name and company, and the form's country.

Like any web request, these requests show the service the customer's IP address and browser. formhint uses the data only to answer the request. It doesn't store it or write it to a log, and it uses no analytics or tracking. Cloudflare carries the traffic to the service. Your shop's server sends nothing to formhint.

* Terms of use: [https://formhint.com/terms/](https://formhint.com/terms/)
* Privacy policy: [https://formhint.com/privacy/](https://formhint.com/privacy/)

The plugin suggests a paragraph for your own privacy policy under Settings → Privacy.

== Installation ==

1. Install the plugin from Plugins → Add New, or upload the `formhint` folder to `/wp-content/plugins/`, and activate it. WooCommerce must be active.
2. Create a free account at [formhint.com](https://formhint.com/register/), create an API key and add your shop's domain to it.
3. Go to WooCommerce → Settings → Integration → formhint, paste the key and save.
4. Open your checkout and type the start of a street.

== Frequently Asked Questions ==

= Do I need an account? =

Yes. The service is free, but it needs an API key. A key works only on the domains you add to it, so it can safely be in the page.

= Does it work with the block checkout? =

Yes. It works with the Checkout block, the classic `[woocommerce_checkout]` shortcode and the address forms under My account.

= Which countries are covered? =

All of them, with the detail the address data has for each country. Streets are well covered in most countries, house numbers are complete in some and patchy in others. Where formhint doesn't know a house number, the customer's own number is kept. If the address notes show up too often in your market, turn them off and keep the suggestions.

= My checkout has a separate house number field. =

Add its selector with the `formhint_woocommerce_forms` filter, for example:

`add_filter( 'formhint_woocommerce_forms', function ( $forms ) {
	foreach ( $forms as &$form ) {
		if ( 'classic-billing' === $form['id'] ) {
			$form['number'] = '#billing_house_number';
		}
	}
	return $forms;
} );`

= Can I change the notes' wording? =

The notes are translatable like any other text of the plugin, so a translation plugin can change them. Czech, French, German, Hungarian, Polish, Romanian, Slovak and Spanish come with the plugin and need WordPress 6.8 or later. Each note can also be turned off on the settings page.

= Will it slow down my checkout? =

The plugin's scripts load from your own site with `defer`, only on the checkout and the account address pages. The widget is about 27 kB compressed. It doesn't hold up the page, and the checkout works as before while it loads.

= Does it add a link to my shop? =

Only if you turn it on. The setting "Link" ends the suggestion list with a small link to formhint.com, and it is off until you turn it on.

= Does it block orders with a wrong address? =

No. The notes are hints for the customer. Nothing is changed or cleared, and the order can always be placed.

= Can I run my own formhint server? =

Yes. Point the widget's requests at it with the `formhint_api_origin` filter. A self-hosted server that allows your shop's domain needs no key.

== Screenshots ==

1. Street suggestions in the block checkout.
2. A note under a mistyped email address, with the fix one click away.
3. The settings page.

== Changelog ==

= 1.1.0 =
* The note under a city or a street with a typing slip, and under a postcode that doesn't match, offers the right one as a button.
* The same for typing slips in first and last names, in ten European countries. It is part of the "Names" check and takes one more call to the API.
* Once the @ is typed, the email field offers gmail.com and the usual mailbox services of the country. It is part of the email check.
* The notes customers see come in Czech, French, German, Hungarian, Polish, Romanian, Slovak and Spanish (WordPress 6.8 or later).
* Tested with WooCommerce 11.4.

= 1.0.0 =
* First release: address suggestions and field checks for the classic checkout, the block checkout and My account.
