# Uplink Font Manager for Bricks

A standalone font manager in the Bricks toolbar, prepared for WordPress.org distribution. Requires WordPress 7.0+, PHP 8.3+, and the separately purchased Bricks theme 2.4.3+.

See [readme.txt](readme.txt) for features, installation instructions, external service disclosures, and converter credits.

Enabled families are also available in Gutenberg's native Typography > Font picker. Font faces and CSS variables load inside its editor canvas, and saved selections use stable family IDs.

## Development and submission

Start every build on a new `build/<version>` branch from `main`. Match the plugin header, VERSION constant, JavaScript import version, and readme stable tag.

Run `npx pressship verify .`, then `npx pressship pack .`. The installable ZIP must contain a single `uplink-font-manager-for-bricks` directory with `uplink-font-manager-for-bricks.php` at its root.

The WordPress.org edition uses WordPress' native update service. Submit the checked ZIP for review before publishing a release in SVN. WordPress.org assigns the final directory slug during review.

The previous GitHub releases remain available under the original plugin identity. Deactivate Enhanced Font Manager for Bricks before activating this edition. Native Bricks records, font files, and persisted font settings are retained.

Licensed under GPL-2.0-or-later. See [converter source and credits](assets/woff2/README.txt).
