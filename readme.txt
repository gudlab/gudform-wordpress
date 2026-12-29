=== GudForm ===
Contributors: gudlab
Tags: forms, embed, gutenberg, survey, contact form
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed hosted GudForm forms in WordPress with a Gutenberg block or a shortcode.

== Description ==

GudForm is a hosted form builder at [gudform.com](https://www.gudform.com). This plugin embeds those forms on a WordPress site. Form logic, storage, and analytics stay on GudForm. You can change a form in the GudForm dashboard without editing the WordPress site.

The plugin ships a **GudForm** block and a `[gudform]` shortcode. Both load `https://www.gudform.com/f/{slug}?embed=1` in an iframe. A small local script listens for `gudform:resize` messages so the iframe height can follow the form.

If you add an API key under Settings > GudForm, the block can list your forms. Without a key, paste the form slug (the last part of `https://www.gudform.com/f/{slug}`).

Create an account at [gudform.com](https://www.gudform.com). API keys live under Settings, API keys in the GudForm dashboard. Docs: [REST API](https://www.gudform.com/docs/api).

== Installation ==

1. Upload the `gudform` folder to `/wp-content/plugins/`, or install the zip from Plugins > Add New.
2. Activate GudForm.
3. Optional: open Settings > GudForm, paste an API key that starts with `ff_`, and save. Use Test connection to confirm.
4. In the block editor, insert the GudForm block and pick a form or paste a slug. Or add `[gudform slug="your-slug"]` in a shortcode block or classic content.

== Frequently Asked Questions ==

= Do I need an API key? =

No. The key is only used to fill the form picker. Anyone who knows a public form slug can embed that form.

= Where do answers go? =

Respondents submit to GudForm inside the iframe. WordPress does not store responses.

= Can I put more than one form on a page? =

Yes. Each iframe resizes from its own `postMessage` source.

= Does this plugin load JavaScript from a CDN? =

No. The resize script is included in the plugin. The iframe loads the hosted form from gudform.com.

= What is the shortcode? =

`[gudform slug="your-slug" height="600"]`

`height` is the initial iframe height in pixels. It then follows resize messages from the form.

== External services ==

This plugin connects to GudForm, a hosted form service.

**Form embed (visitors)**

Pages that include the block or shortcode load an iframe from `https://www.gudform.com/f/{slug}?embed=1`. The form runs on GudForm. Answers, uploads, and any payment fields are handled by GudForm, not by WordPress.

**Forms list (site admins and editors)**

When an API key is saved, WordPress PHP calls `GET https://gudform.com/api/v1/forms` with `Authorization: Bearer {key}` to list forms for the Gutenberg picker and the Test connection button. The browser never sends the key. There is no CORS on that API, which is why the plugin uses `wp_remote_get` on the server. The list is cached in a transient for two minutes.

GudForm terms of service: [https://www.gudform.com/terms](https://www.gudform.com/terms)
GudForm privacy policy: [https://www.gudform.com/privacy](https://www.gudform.com/privacy)
GudForm API docs: [https://www.gudform.com/docs/api](https://www.gudform.com/docs/api)

== Changelog ==

= 1.0.0 =
* First release: settings page, form picker block, shortcode, iframe embed, resize script.

== Upgrade Notice ==

= 1.0.0 =
First release.
