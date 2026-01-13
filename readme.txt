=== Self Code Snippets ===
Contributors: atexcode
Tags: code snippets, custom code, php, css, javascript
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add custom code snippets (PHP, CSS, JavaScript, HTML) and insert scripts or markup with hooks, placements, and conditions.

== Description ==

Self Code Snippets lets administrators add and manage reusable code snippets without editing theme files. Add PHP snippets to WordPress hooks, or inject HTML/CSS/JS into the head, footer, content, or custom hook locations. Use conditions to target specific pages or custom slugs for precise control.

Highlights:

* PHP snippets with hook selection and priority control.
* HTML, CSS, and JS snippets with placement options (head, footer, before/after content, custom hooks).
* Page and slug conditions to scope where snippets run.
* Modern admin UI with code editor highlighting for each language.
* Safe defaults, sanitization, and clear warnings for PHP execution.

== Installation ==

1. Upload the plugin folder to the /wp-content/plugins/ directory.
2. Activate the plugin through the Plugins menu in WordPress.
3. Visit Code Snippets in the WordPress admin menu.

== Frequently Asked Questions ==

= Does this plugin execute PHP snippets? =
Yes. PHP snippets are executed in the context of the selected hook. Only trusted administrators should use PHP snippets.

= Can I target a specific page? =
Yes. Use the Condition field in the snippet editor to select a page or enter a custom slug.

== Screenshots ==

1. Snippet list and dashboard.
2. Snippet editor.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
