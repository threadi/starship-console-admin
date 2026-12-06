# Starship Console Admin

## About

This repository provides the WordPress plugin _Starship Console Admin_: the admin color
scheme “LCARS”, the LCARS toolbar on the front end, sounds in the dashboard (Web Audio API,
can be switched off per user in the profile) and a login page in the LCARS style.
It is the companion plugin for the theme _Starship Console_, but works without it.

▶️ [Demo in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/threadi/starship-console-admin/master/.github/blueprints/demo.json) –
opens the dashboard with the color scheme “LCARS”, logged in as `admin`.
The demo installs the latest release from GitHub, so it works as soon as a release exists.
The Blueprint is in `.github/blueprints/demo.json`.

The repository is the basis for the release ZIP. It can also run as a plugin as it is
for development, after the steps below.

## Usage

After checkout go through the following steps:

### By hand

Run the following commands in this order:

1. `composer install`
2. `npm i`
3. `npm run build`
4. after that the plugin can be activated in WordPress.

### Using ant

1. copy _build/build.properties.dist_ to _build/build.properties_.
2. modify the _build/build.properties_ file - note the comments in the file.
3. execute the following command in _build/_: `ant init`
4. after that the plugin can be activated in WordPress.

### Using Taskfile

1. Run this command: `task prepare`
2. after that the plugin can be activated in WordPress.

## Styles

The color scheme is built from the WordPress core sources, just like the schemes that come
with WordPress (`src/scss/wp-core/`, taken from WordPress 7.1.5).
WordPress before 7.0 still uses fixed blue colors at a few places of its admin styles; the
section “WordPress before 7.0” at the end of `src/scss/colors.scss` covers them, so the scheme
also looks right with WordPress 6.6.

- `src/scss/colors.scss` – color scheme (core sources + LCARS additions)
- `src/scss/admin-bar.scss` – LCARS toolbar for the front end
- `src/scss/_config.scss`, `src/scss/_lcars.scss` – shared configuration, colors and mixins
- `src/scss/wp-core/_admin-bar.scss` – generated with `npm run extract-admin-bar`
- `assets/css/login.css` – login page (plain CSS)

The compiled files in `assets/css/` are committed. After a change of the SCSS sources run
`npm run build` and commit the result; the workflow “Testing” checks this.

After major WordPress updates: copy the files of `wp-admin/css/colors/` (`_admin.scss`,
`_variables.scss`, `_mixins.scss`, `_tokens.scss`) to `src/scss/wp-core/`, run
`npm run extract-admin-bar` and `npm run build`.

## Checks and tests

```bash
composer phpstan            # PHPStan (level in phpstan.neon)
vendor/bin/phpcs .          # WordPress Coding Standards
vendor/bin/phpcbf .         # fix what can be fixed automatically
composer test-install       # install the WordPress test suite (once, needs a MySQL database)
composer test               # PHPUnit
composer test-multisite     # PHPUnit in a multisite (includes tests/Unit/Plugin/Multisite.php)
composer test-coverage      # PHPUnit with code coverage (needs PCOV)
npx playwright install chromium   # browser for the Playwright tests (once)
npm run test:e2e            # browser tests in WordPress Playground (tests/Playwright)
```

The same checks run in the GitHub Action “Testing” for every pull request and push to `master`:
PHPUnit with PHP 8.2 to 8.6, against WordPress 6.6 (the oldest supported version) and in a
multisite; Playwright with the latest WordPress and with WordPress 6.6.

### Browser tests

The Playwright tests start WordPress in Playground with this plugin and check what PHPUnit cannot
see: the readability of all menu entries (contrast on hover and focus), the colors of the scheme
with every supported WordPress version, the flyout menus, the sounds, the setting in the profile,
the login page, the toolbar on the website and the display of updates. Environment variables:

- `STARSHIP_PLAYGROUND_WP` – WordPress version, e.g. `6.6` (default: latest).
- `STARSHIP_PLAYGROUND_WP_DIR` – a local WordPress directory instead of a download (e.g. without internet access).
- `STARSHIP_PLAYGROUND_PLUGIN_DIR` – test another directory, e.g. a release in `dist/starship-console-admin`.
  The test of the updates only runs with a release, as the plugin does not check for updates in the repository.
- `STARSHIP_CHROME_PATH` – use an installed Chrome instead of the browser of Playwright.

The GitHub Action “Build release zip” runs these tests with the zip of the release before it is published.

## Release

All ways use `bin/build-release.sh`, so they create the same release ZIP as the GitHub Action
“Build release zip”. Only the GitHub Action also runs Plugin Check and the smoke test in WordPress Playground.

### From local environment with ant

1. set the version number in _build/build.properties_.
2. execute the following command in _build/_: `ant build` (with tests and checks) or `ant release-zip` (without).
3. after that you will find the zip file `starship-console-admin_<version>.zip` in the release directory.

Ant must not run as root. `ant build` needs a MySQL database for the tests, see `composer test-install-during-build`.

### From local environment with Taskfile

1. execute the following command in the main directory: `task release -- 0.4.0` - adjust the version number.
2. after that you will find a zip file in the release directory, which could be used in WordPress to install it.

### On GitHub

1. Add a section for the version to `changelog.md`.
2. Push a tag with the version number, e.g. `0.4.0`.
3. The GitHub Action “Build release zip” creates the ZIP (with Plugin Check and a smoke test in
   WordPress Playground) and publishes the release with the notes from `changelog.md`.

## Updates

The plugin updates itself from the releases on GitHub: the header `Update URI` points to the
repository, so WordPress asks `app/Plugin/Updates.php` for updates instead of WordPress.org.
It reads the latest release via the GitHub API (cached for six hours, errors for one hour) and
uses its ZIP file (`starship-console-admin.zip`, uploaded by the GitHub Action “Build release zip”).
Pre-releases are not offered.

No update check happens

- if the plugin runs from the repository: the version is still `@@VersionNumber@@`, and an
  update would replace the working copy,
- in the development mode (`WP_DEVELOPMENT_MODE` set to `plugin` or `all`).

WordPress only asks for updates from other sources after a successful update check at
WordPress.org; without a connection to WordPress.org, no update from GitHub is shown either.

The WordPress plugin directory does not allow plugins to update themselves. For a submission there,
the header `Update URI` and `app/Plugin/Updates.php` would have to be removed. The GitHub Action
therefore runs Plugin Check without the check `plugin_updater`.

## Hooks

- `starship_console_admin_style_suffix` – suffix of the style files (`.min`, or empty with `SCRIPT_DEBUG`).
- `starship_console_admin_sound_config` – settings of the sounds: `volume` (0–100, default 40) and
  `delay` (milliseconds by which page changes wait so that the tone is not cut off, default 110).

## Translations

The texts are in English. The POT file and the German translation are in `languages/`.
Update the POT file with `wp i18n make-pot . languages/starship-console-admin.pot`.

## License

GPL-3.0-or-later, see `LICENSE`. The font Antonio is licensed under the
SIL Open Font License 1.1 (`assets/fonts/OFL.txt`).
