=== WP Forms Puzzle Captcha ===
Contributors: rnitinb
Donate link: https://www.paypal.me/NitinRathod45
Tags: captcha, puzzle captcha, contact form 7, anti-spam, login security
Requires at least: 5.6
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 5.2.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a drag-to-solve puzzle captcha to the login, registration, lost password and comment forms, and to Contact Form 7.

== Description ==

This plugin used to add Puzzle Captcha to WordPress login and Register form and various WordPress Forms Plugins. Currently, it support only Contact Form 7 plugin.

Users must solve the puzzle captcha to confirm that they are not a robot before submitting login form of wp-admin, register form of wp-admin and contact form 7. It’s an easy way to solve the puzzle, just drag arrow from left to right to solve the puzzle and it is hard for bots to solve.

= How does it work? =

After activation of plugin, go to setting page of the plugin from where you can enable/disable the puzzle captcha for login form and register form of admin and there is an instruction of how to add puzzle captcha to Contact form 7 plugin.

== Frequently Asked Questions ==

Do you have questions or issues with WP Forms Puzzle Captcha? Use support to contact us.(https://wordpress.org/support/plugin/wp-forms-puzzle-captcha/)

== Installation ==

1. Upload the files to the plugin folder of your site
2. Activate it from the Plugins Page

== Privacy ==

The captcha is checked on your own server. The plugin does not contact an external service and loads its puzzle images from its own folder. It stores short-lived, single-use challenge tokens and short-lived rate-limit counters as WordPress transients; both expire on their own.

== Credits ==

The puzzle slider is based on SliderCaptcha by ArgoZhang (https://github.com/ArgoZhang/SliderCaptcha), licensed under the Apache License 2.0, and modified for this plugin.

== Changelog ==

= 5.2.5 =
* Security: the puzzle answer is no longer sent to the browser. The server draws the hole and the piece, and checks the drop position.

= 5.2.4 =
* WordPress.org preparation: bundled admin menu strings now use this plugin's text domain; readme updated; tested with WordPress 7.2.
* Removed the remote image fallback (picsum.photos); only the bundled images are used.
* Text domain changed to wp-forms-puzzle-captcha to match the plugin slug.


= 5.2.3 - OCTOBER 21 2026 =

* Fix: a thin line could appear around the refresh icon on hover on scaled displays (for example 125% Windows display scaling). The icon is now an inline SVG and no longer rotates on hover; it changes colour instead.

= 5.2.2 - OCTOBER 21 2026 =

* Fix: the captcha now works on pages served from a page cache (e.g. WP Fastest Cache). An expired or already used token, or an old security nonce in a cached page, no longer stops the puzzle from loading; a fresh single-use challenge is issued automatically.
* Fix: the "Please solve the puzzle to comment" screen showed the Back link twice.

= 5.2.1 - OCTOBER 21 2026 =

* Fix: the refresh button no longer picks up theme button borders, shadows or outlines on hover, focus or click (seen with Astra). Keyboard focus still shows an accent-coloured ring.

= 5.2.0 - OCTOBER 21 2026 =

* New: redesigned captcha box with Light and Dark styles (Settings > Appearance). Light is the default.
* New: optional accent colour setting and --wfpc-accent CSS variable for themes.
* New: accessible refresh button and a status line for success and error messages.
* Fix: puzzle background images no longer show as a black or flat colour box. New lightweight textured images.
* Fix: drag tolerance is now 8px, the same as the server check, so the puzzle is easier to solve.
* Fix: Contact Form 7 tag generator updated to the version 2 API (no deprecation notice). Older Contact Form 7 versions still work.
* Fix: the slider label no longer overlaps the handle after the puzzle is solved.

= 5.1.0 - OCTOBER 20 2026 =

* New: Joins the shared "Nitin Rathod" admin menu when other Nitin Rathod plugins are installed. Settings appear as one "WFP Captcha" item with the same 6 tabs.
* New: Old settings links (admin.php?page=wfpc_getting_started) redirect to the new location, including the selected tab.
* Tweak: The Plugins page "Settings" link points to the current settings screen.
* The plugin keeps its own top-level menu when grouping is turned off. Captcha behaviour and settings are unchanged.

= 5.0.0 - OCTOBER 13 2026 =

Security: Captcha can no longer be bypassed by calling the verify request. The puzzle position is created and checked on the server, and each challenge is single-use.
Security: Settings forms now require a nonce, which closes the CSRF and stored XSS issues.
Security: Admin tab include is limited to known tabs.
Security: Removed PHP sessions. Challenges are stored in transients.
Fix: Output is escaped. Login, register, comment and lost-password checks no longer depend on a session flag.

= 4.1 - FEBRUARY 28 2022 =

In v4.1, we have fixed 1 issue.

Fix: Not working with the multiple forms. This is fixed now.

= 4.0 - SEPTEMBER 24 2021 =

In v4.0, we have added 1 enhancement.

Enhancement: Added captcha field for lost password form.

= 3.0 - MAY 29 2021 =

In v3.0, we have added 1 enhancement, fixed 2 bugs.

Enhancement: Added captcha field for comment form.
Fix: There was an issue with translating the plugin into other languages. This is fixed now.
Fix: There was a typo error in description texts. This is fixed now.

= 2.0 - APRIL 03 2021 =

In v2.0, we have added 3 enhancements.

Enhancement: Added texts options for the login form.
Enhancement: Added texts options for the register form.
Enhancement: Added texts options for the contact form 7 form.

= 1.0 =

* initial release