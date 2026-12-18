# Contributing to Karla

Karla is easy to extend and contributions are highly appreciated.

Before you make a pull request make sure all tests still run and, if you have added functionality, that appropriate tests have been added.

## Prerequisites

- PHP 8.0 or newer (8.2+ recommended)
- Composer
- ImageMagick 6.x or 7.x
- Git

## Quick Start

1. **Clone the repository:**
   ```bash
   git clone https://github.com/localgod/karla.git
   cd karla
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Run tests:**
   ```bash
   composer run unit
   ```

## ImageMagick Version Support

Karla automatically detects and supports both ImageMagick 6 and 7:

- **ImageMagick 6:** Uses traditional commands (`convert`, `identify`, `composite`)
- **ImageMagick 7:** Uses unified `magick` command with subcommands

No code changes needed - it just works! ✨

### Verifying Your Installation

Check which version you have:

```bash
# ImageMagick 7
magick -version

# ImageMagick 6
convert -version
```

## Running Tests

Karla is tested with PHP 8.2 to 8.6 on Linux, and with PHP 8.6 on macOS and Windows.

### Unit Tests

```bash
# Run all tests
composer run unit

# Run specific test
composer run unit -- --filter BackgroundTest
```

With Xdebug or PCOV enabled, an HTML coverage report is written to ./coverage/index.html

### Code Style

Karla is [PSR-12](https://www.php-fig.org/psr/psr-12/) compliant.

```bash
# Check code style
composer run cs

# Fix code style automatically
composer run cs-fix
```

Please keep pull requests compliant.

## Project Structure

```
karla/
├── src/
│   └── Karla/          # Main source code
│       ├── Action/     # ImageMagick actions (resize, crop, etc.)
│       ├── Cache/      # Caching implementations
│       └── Program/    # ImageMagick program wrappers
├── tests/
│   └── unit/           # PHPUnit tests
│       ├── TestHelper.php  # Cross-platform test utilities
│       └── bootstrap.php   # Test bootstrap with auto-detection
└── docs/               # Documentation site (static HTML, published to GitHub Pages)
```

## Documentation

The documentation site is plain HTML and CSS in `docs/`, with no build step. Preview it with PHP's built-in server:

```bash
php -S localhost:8080 -t docs
```

Every push to `master` publishes `docs/` to GitHub Pages, together with the latest coverage report under `coverage/`.
The example images in `docs/images/` were produced by running each example with Karla; regenerate an image whenever
its example changes.

## Adding New Features

1. **Write tests first** - Use TestHelper for cross-platform compatibility
2. **Follow PSR-12** - Run `composer run cs` to check
3. **Update documentation** - Keep README and docs in sync
4. **Test on multiple platforms** - CI runs on Linux, macOS, and Windows

## Cross-Platform Development

### TestHelper Utilities

When writing tests, use `TestHelper` for platform-aware assertions:

```php
use TestHelper;

// In setUp() method
if (!TestHelper::isImageMagickAvailable(PATH_TO_IMAGEMAGICK)) {
    $this->markTestSkipped('ImageMagick not available');
}

// For command assertions
$expected = TestHelper::buildExpectedCommand(
    PATH_TO_IMAGEMAGICK,
    'convert',
    '-resize 100x100 input.jpg output.png'
);
```

### Path Handling

- Use forward slashes `/` even on Windows
- The `Karla` class handles platform-specific path conversion
- Bootstrap auto-detects ImageMagick on Windows in common locations

## Common Issues

### Tests Failing with "ImageMagick not available"

1. Verify ImageMagick is installed: `magick -version` or `convert -version`
2. Check ImageMagick is in a standard location or update `bootstrap.php` detection paths
3. Ensure the path includes a trailing slash

### Windows: "convert is not recognized"

Windows has a built-in `convert.exe` for disk operations. Solutions:
1. Use ImageMagick 7 (uses `magick` instead)
2. Ensure ImageMagick path comes before `C:\Windows\System32` in PATH
3. Update the `$possiblePaths` array in `tests/unit/bootstrap.php` with your custom path

### PSR-4 Autoloading Issues

After updating from PSR-0 to PSR-4:
```bash
composer dump-autoload
```

## Pull Request Checklist

Before submitting a pull request:

1. ✅ All tests pass: `composer run unit`
2. ✅ Code style is clean: `composer run cs`
3. ✅ New features have tests
4. ✅ Documentation is updated
5. ✅ Commits are clear and descriptive
6. ✅ The pull request title starts with a [conventional-commit](https://www.conventionalcommits.org/) type, such as
   `feat: add blur()` or `fix: keep transparency when flattening`, or the pull request has a matching label

## Releases

[Release Drafter](https://github.com/release-drafter/release-drafter) keeps a draft GitHub release up to date as pull
requests are merged. It groups each change by the pull request's title or label:

| Title prefix | Label | Section | Version bump |
|---|---|---|---|
| `feat!:`, `fix!:` (any type with `!`) | `breaking` | Breaking changes | major |
| `feat:` | `enhancement` | Features | minor |
| `fix:` | `bug` | Bug fixes | patch |
| | `security` | Security | patch |
| `docs:` | `documentation` | Documentation | patch |
| `chore:`, `ci:`, `build:`, `refactor:`, `test:`, `perf:`, `style:`, `revert:` | `maintenance`, `refactoring` | Maintenance | patch |
| | `dependencies` (added by Dependabot) | Dependencies | patch |

A pull request labelled `skip-changelog` is left out. A check on each pull request fails until its title or labels
match one of these. To release, update `CHANGELOG.md`, then edit and publish the draft release on GitHub; publishing
creates the version tag, which Packagist picks up.

## Continuous Integration

CI automatically runs on:
- **Platforms:** Linux, macOS, Windows
- **PHP versions:** 8.2, 8.3, 8.4, 8.5, 8.6
- **ImageMagick:** Automatically installed (latest stable)

The workflow:
1. Installs ImageMagick
2. Sets up PHP with required extensions
3. Runs code style checks
4. Runs unit tests
5. Generates coverage reports

## Resources

- [ImageMagick Documentation](https://imagemagick.org/)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [PSR-12 Coding Standard](https://www.php-fig.org/psr/psr-12/)
- [Composer Documentation](https://getcomposer.org/doc/)

## Getting Help

- 📖 [Documentation](http://localgod.github.io/karla/)
- 🐛 [Issue Tracker](https://github.com/localgod/karla/issues)
- 💬 [Discussions](https://github.com/localgod/karla/discussions)

Thank you for contributing! 🚀
