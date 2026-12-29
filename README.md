# GudForm for WordPress

WordPress plugin that embeds hosted [GudForm](https://www.gudform.com) forms. Build and edit forms at gudform.com; this plugin puts them on the site with a Gutenberg block or `[gudform slug="your-slug"]`.

Signup: [gudform.com](https://www.gudform.com)

This repository is the plugin source. It is not published to wordpress.org yet.

## What it does

- Settings > GudForm stores a GudForm API key (`ff_…`) for administrators. The full key is never printed back in the form. Test connection calls `GET /forms` from PHP.
- Gutenberg block **GudForm**: pick a form when a key is set, or paste a slug. Optional initial height.
- Shortcode: `[gudform slug="your-slug" height="600"]`
- Both render `https://www.gudform.com/f/{slug}?embed=1` and load `assets/js/gudform-resize.js`. The script accepts `gudform:resize` only when `event.origin` is `https://www.gudform.com` or `https://gudform.com`, and only for the iframe whose `contentWindow` is `event.source`.

Form answers stay on GudForm. The plugin does not call the API from the browser (the API has no CORS).

## Requirements

- WordPress 6.6 or later
- PHP 7.4 or later
- A published GudForm form slug. An API key is optional.

## Local development

```bash
npm install
npm run build
```

PHP lint (WordPress coding standards):

```bash
composer install
composer phpcs
```

[wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) (Docker):

```bash
npm install
npx wp-env start
```

Then open the site wp-env prints, activate GudForm, and add a key at Settings > GudForm if you want the form picker.

Rebuild the block after editor JS changes: `npm run build` (or `npm start`). Commit the `build/` folder; WordPress loads the compiled block from there.

## Layout

| Path | Role |
| --- | --- |
| `gudform.php` | Bootstrap |
| `includes/` | Settings, API client, REST proxy, embed |
| `src/` | Block source (`block.json`, editor JS) |
| `build/` | Compiled block (commit this) |
| `assets/js/gudform-resize.js` | Front-end resize listener |
| `uninstall.php` | Deletes the API key option and forms transient |

REST routes (cookie + nonce, no API key in the response):

- `GET /wp-json/gudform/v1/forms` (`edit_posts`)
- `POST /wp-json/gudform/v1/connection` (`manage_options`)

## Licence

Dual-licensed MIT and GPL-2.0-or-later. See `LICENSE`. Plugin headers use GPL-2.0-or-later for the WordPress.org directory.
