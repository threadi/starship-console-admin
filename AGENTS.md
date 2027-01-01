# AGENTS.md

Instructions for AI agents working on this repository.

## Commands

```bash
composer install             # PHP packages (dev tools, autoloader)
composer dump-autoload       # after adding a class in app/: the autoloader is classmap-authoritative
npm i && npm run build       # compile the SCSS sources to assets/css/
npm run extract-admin-bar    # regenerate src/scss/wp-core/_admin-bar.scss from _admin.scss
composer phpstan             # PHPStan
vendor/bin/phpcs .           # WordPress Coding Standards
composer test-install        # WordPress test suite (once)
composer test                # PHPUnit
composer test-multisite      # PHPUnit in a multisite
npm run test:e2e             # Playwright tests in WordPress Playground (tests/Playwright)
task release -- x.y.z        # checks and the release ZIP (bin/build-release.sh)
cd build && ant build        # the same with tests, version from build/build.properties
```

## Layout

| Path | Role |
|------|------|
| `starship-console-admin.php` | Bootstrap, constants `STARSHIP_CONSOLE_ADMIN_PLUGIN`, `STARSHIP_CONSOLE_ADMIN_VERSION` |
| `app/Plugin/Init.php` | Initialization, loads the translations and the features |
| `app/Plugin/Color_Scheme.php` | Admin color scheme "Starship Console" (key `starship`) |
| `app/Plugin/Admin_Bar.php` | Console toolbar on the front end for users with the scheme |
| `app/Plugin/Login.php` | Login page in the console style |
| `app/Plugin/Sound.php`, `assets/js/sound.js` | Sounds in the dashboard; setting per user in the profile (user meta `starship_console_admin_sound` = `off`) |
| `app/Plugin/Uninstall.php`, `uninstall.php` | Uninstallation |
| `tests/Unit/`, `tests/Playwright/` | PHPUnit tests (also in a multisite) and browser tests; a new feature gets tests in both where it shows in the browser |
| `app/Plugin/Helper.php` | URLs, paths, style suffix, version |
| `src/scss/` | SCSS sources; `wp-core/` holds the core sources of WordPress (do not edit by hand) |
| `src/scss/colors.scss` | Color scheme; the last section covers WordPress before 7.0 ("Requires at least" is 6.6) |
| `assets/css/` | Compiled styles (committed) and `login.css` |
| `languages/` | POT file and German translation (not part of the release, there they come from translate.wordpress.org) |
| `.wordpress-org/` | Icon and banner for the WordPress plugin directory (SVN directory `assets/`, not part of the release) |
| `tests/Unit/` | PHPUnit tests with the WordPress test suite |

## Principles

- The plugin saves no data of its own. The only data it touches is the user meta `admin_color` with the value `starship`, which the uninstallation removes.
- The color scheme is built from the core sources of WordPress. Console additions go into `src/scss/colors.scss`, shared values into `_starship.scss`; never change files in `src/scss/wp-core/` by hand.
- After every change of the SCSS sources run `npm run build` and commit the compiled files; the workflow "Testing" fails otherwise.
- No queries in normal requests: the front-end check only reads the user option of the logged-in user.
- No brand names of films, series or their rights holders in code, texts, file names or keys; `tests/Unit/Plugin/Files.php` checks this.

## Coding conventions

- ABSPATH guard on PHP files; singletons via `get_instance()`; typed properties and return types.
- WordPress Coding Standards (`phpcs.xml.dist`), PHPStan level as configured in `phpstan.neon`.
- Every user-facing text translatable with the text domain `starship-console-admin`, `translators:` comments for placeholders. Source texts are English.
- Every new hook gets a DocBlock. Prefix `starship_console_admin_`.
- Changelog: every change in `changelog.md` under the next version (Added, Changed, Fixed).
- The version number in `starship-console-admin.php` and `readme.txt` stays `@@VersionNumber@@`; `bin/build-release.sh` sets it in the release.

## Tests

- PHPUnit with the WordPress test suite. Base class `tests/starshipConsoleAdminTests.php` (removes registered styles after each test, creates users with a color scheme).
- One test class per class in `app/`, in `tests/Unit/Plugin/`.
- Each fixed problem gets a test which fails without the fix.

## Do not

- Delete anything without asking the author first.
- Add an own update check or the header `Update URI`: the WordPress plugin directory does not allow it.
- Edit `src/scss/wp-core/` or `vendor/` by hand.
- Ship `AGENTS.md`, `tests/`, `src/` or `bin/` in the plugin ZIP: `bin/build-release.sh` lists the shipped paths explicitly.
- Rename the release asset `starship-console-admin.zip`: the Playground demo downloads it.
