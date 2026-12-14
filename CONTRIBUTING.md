# Contributing to exp_announcement_banner

Thank you for helping. This guide covers how to propose changes so they can be merged quickly and keep working.

## Before you start

- For a bug, open an issue with the extension version, Exponential version, PHP version, browser, steps and what you
  expected.
- For a new class attribute, setting or behavior change, open an issue first: the class identifier, its attribute
  identifiers, the settings and the JSON fields of `exp_announcement_banner/list` are public interface.
- Security problems: never in an issue, see [SECURITY.md](SECURITY.md).

## Working on the code

```bash
git clone https://github.com/se7enxweb/exp_announcement_banner.git
cd exp_announcement_banner
php tests/run.php                       # kernel-free tests, ends in PASS or FAIL
find . -name '*.php' -exec php -l {} \;
```

For the browser parts, install the extension on a test site from your clone and follow
[doc/USAGE.md](doc/USAGE.md#test-it-by-hand).

## Rules of the code

- PHP 7.4 syntax as the floor (no `match`, no constructor promotion, no union types, no nullsafe operator), and no
  function deprecated in the newest PHP.
- The rules of who sees which banner live in `expAnnouncementBannerList`, as pure functions with tests. Kernel code
  (`expAnnouncementBanner`) only reads content and settings and calls them.
- The browser script stays ES5 syntax, builds markup with `textContent` only and never parses HTML from the server.
- No `<style>` blocks and no `style` attributes; theming through the `--exp-ab-*` custom properties, with a dark value
  for every colour token.
- Every visible string goes through `i18n( 'extension/exp_announcement_banner' )` in the templates.

## Commits and pull requests

- Small, focused commits. Messages start with `Added:`, `Updated:`, `Removed:` or `Renamed:` and say what changed and
  why.
- Update the docs in the same pull request as the code, with a line in doc/CHANGELOG.md under "Unreleased".

## License

By contributing you agree that your contribution is licensed under the GNU General Public License v2.0 or any later
version, like the rest of the project.
