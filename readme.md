# Self Code Snippets

[![WordPress Version](https://img.shields.io/badge/WordPress-5.8%2B-blue)](https://wordpress.org)
[![Tested Up To](https://img.shields.io/badge/Tested%20Up%20To-6.9-blue)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPLv2%2B-green)](https://www.gnu.org/licenses/gpl-2.0.html)

Self Code Snippets lets administrators add and manage reusable code snippets without editing theme files. Add PHP snippets to WordPress hooks, or inject HTML/CSS/JS into the head, footer, content, or custom hook locations. Use conditions to target specific pages or custom slugs for precise control.

## Features

- PHP snippets with hook selection and priority control.
- HTML, CSS, and JS snippets with placement options (head, footer, before/after content, custom hooks).
- Page and slug conditions to scope where snippets run.
- Modern admin UI with code editor highlighting for each language.
- Safe defaults, sanitization, and clear warnings for PHP execution.
- Status toggle, search, sorting, and pagination for easy management.

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher

## Installation

1. Upload the `self-code-snippets` folder to `/wp-content/plugins/`.
2. Activate the plugin via the Plugins menu in WordPress.
3. Open **Code Snippets** in the WordPress admin menu.

## Usage

1. Click **Add New Snippet**.
2. Choose a snippet type: PHP, JavaScript, CSS, or HTML.
3. Select a hook or placement location.
4. Optionally set conditions to limit where it runs.
5. Save and enable the snippet.

## Security Notes

- Only trusted administrators should create PHP snippets.
- PHP snippets execute in WordPress context and can affect site behavior.
- Use conditions to reduce risk by limiting scope.

## FAQ

**Does this plugin execute PHP snippets?**
Yes. PHP snippets are executed in the context of the selected hook. Only trusted administrators should use PHP snippets.

**Can I target a specific page?**
Yes. Use the Condition field in the snippet editor to select a page or enter a custom slug.

## Changelog

### 1.0.0
- Initial release.

## Support

For support or feature requests, contact: athar.techs@gmail.com

## License

GPLv2 or later. See https://www.gnu.org/licenses/gpl-2.0.html
