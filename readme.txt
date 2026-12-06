=== Starship Console Admin ===
Contributors: threadi
Tags: admin, color scheme, login, lcars, dark mode
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: @@VersionNumber@@
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Admin color scheme “LCARS” and a login page in the LCARS style.

== Description ==

Gives the dashboard, the toolbar and the login page the look of a futuristic starship console. Companion plugin for the Starship Console theme, but it works with any theme.

* Admin color scheme “LCARS”: black, orange, violet; the font Antonio in the
  menu, toolbar and headings; menu items and the entries of the flyout menus
  as pills; a frame made of a stripe along the menu column that merges at the
  top with a curve into the segmented bar below the toolbar.
  Primary buttons are orange with black text; notices are pill-shaped with a
  colored cap on the left.
* Toolbar on the front end: users with the color scheme “LCARS” also see the
  styled toolbar (colors, font, segmented bar, dropdown menus) on the website.
* Sounds: short signal tones on clicks on controls in the dashboard, generated
  in the browser (no audio files). Each user can switch them off in the
  profile.
* Login page: the site name instead of the WordPress logo, the form as a
  console panel, a pill-shaped button.

The plugin saves only the sound setting of users who switched the sounds off. It does not track anything. The only external connection is the check for updates on GitHub (see below).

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

= How do I switch off the sounds? =

Under Users → Profile → Sounds. The setting applies to your own user only. The sounds play only with the color scheme “LCARS”.

= How do I get updates? =

The plugin is distributed via GitHub. WordPress checks the latest release there (https://github.com/threadi/starship-console-admin/releases) and shows updates like for any other plugin, including auto-updates. The check requests the public GitHub API without any data of your website; its result is cached for six hours.

= What happens when I delete the plugin? =

Users with the color scheme “LCARS” get the default color scheme of WordPress back, the sound setting of all users and the cached data of the latest release are removed. The plugin leaves no other data behind.

== Translations ==

All texts are translatable (text domain starship-console-admin). A German translation is included. Translations from translate.wordpress.org take precedence over the included one.

== Copyright ==

Starship Console Admin, (C) 2026 Thomas Zwirner, GPLv3 or later.

The color scheme is compiled from the SCSS files of WordPress (GPLv2 or later).

Antonio (font), Copyright 2013 The Antonio Project Authors, SIL Open Font License 1.1, see assets/fonts/OFL.txt.

== Changelog ==

= @@VersionNumber@@ =
- Initial release
