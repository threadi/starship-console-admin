=== Starship Console Admin ===
Contributors: threadi
Tags: admin, color scheme, login, lcars, dark mode
Requires at least: 7.1
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: @@VersionNumber@@
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Admin color scheme “LCARS” and a login page in the LCARS style.

== Description ==

Gives the dashboard, the toolbar and the login page the look of a futuristic starship console. Companion plugin for the Starship Console theme, but it works with any theme.

* Admin color scheme “LCARS”: black, orange, violet; the font Antonio in the
  menu, toolbar and headings; menu items as pills; a frame made of a stripe
  along the menu column that merges at the top with a curve into the
  segmented bar below the toolbar.
  Primary buttons are orange with black text; notices are pill-shaped with a
  colored cap on the left.
* Toolbar on the front end: users with the color scheme “LCARS” also see the
  styled toolbar (colors, font, segmented bar) on the website.
* Login page: the site name instead of the WordPress logo, the form as a
  console panel, a pill-shaped button.

The plugin only adds styles. It saves no settings, loads nothing from external servers and does not track anything.

The design is inspired by LCARS, the computer interface from Star Trek. This is an unofficial fan project. It is not affiliated with, endorsed or sponsored by CBS Studios or Paramount. Star Trek and related names are trademarks of their respective owners.

The source code, including the SCSS sources of the styles and the build tools, is available on GitHub: https://github.com/threadi/starship-console-admin

== Installation ==

1. Install the plugin via Plugins → Add New, or upload the ZIP file there.
2. Activate the plugin.
3. Select the color scheme “LCARS” under Users → Profile → Administration Color Scheme.

The login page uses the new style right after the activation.

== Frequently Asked Questions ==

= Do I need the Starship Console theme? =

No. The color scheme, the toolbar and the login page work with every theme.

= Why do I not see the style in the dashboard? =

Each user selects the color scheme in their own profile: Users → Profile → Administration Color Scheme → “LCARS”.

= What happens when I delete the plugin? =

Users with the color scheme “LCARS” get the default color scheme of WordPress back. The plugin leaves no other data behind.

== Translations ==

All texts are translatable (text domain starship-console-admin). A German translation is included. Translations from translate.wordpress.org take precedence over the included one.

== Copyright ==

Starship Console Admin, (C) 2026 Thomas Zwirner, GPLv3 or later.

The color scheme is compiled from the SCSS files of WordPress (GPLv2 or later).

Antonio (font), Copyright 2013 The Antonio Project Authors, SIL Open Font License 1.1, see assets/fonts/OFL.txt.

== Changelog ==

= @@VersionNumber@@ =
- Added uninstallation: users with the color scheme “LCARS” get the default color scheme back
- Added GitHub Actions, PHPUnit tests and an Ant build file for the release
- Changed code into classes, requires PHP 8.2 or newer
- Changed readme for the WordPress plugin directory

= 0.3.0 =
- Added toolbar in the LCARS style on the front end for users with the color scheme “LCARS”
- Changed primary buttons to orange with black text, also in block editor components
- Changed notices to the pill-shaped button format

= 0.2.0 =
- Changed license to GPL-3.0-or-later, all texts in English, German translation added

= 0.1.0 =
- Initial release
