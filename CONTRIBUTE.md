# Contributing to Karla

Karla is easy to extend and contributions are highly appreciated.

Before you make a pull request make sure all tests still run and, if you have added functionality, that appropriate tests have been added.

## Prerequisites

- PHP 8.4 or newer. Karla itself runs on PHP 8.2, but `composer.lock` pins PHPUnit 13, which needs PHP 8.4. On PHP 8.2
  or 8.3, run `composer update` instead of `composer install` to get PHPUnit 11 or 12.
- Composer
- ImageMagick 6.x or 7.x
- Git

Alternatively, open the repository in the [dev container](.devcontainer/devcontainer.json) (VS Code, GitHub Codespaces),
which comes with PHP, Composer, ImageMagick 7 and Xdebug.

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
   composer run test
   ```

## ImageMagick Version Support

Karla automatically detects and supports both ImageMagick 6 and 7:

- **ImageMagick 6:** Uses traditional commands (`convert`, `identify`, `composite`)
- **ImageMagick 7:** Uses unified `magick` command with subcommands

No code changes needed - it just works! ✨

### Argument order

ImageMagick 6's `convert` applies options in any position, but ImageMagick 7's `magick` processes arguments in order and
fails with "no images found" on an operation placed before the input file. Actions add their option with
`setInputOption()`, and `CommandBuilder` builds each version's order. On ImageMagick 7 it puts read settings
(`-density`, `-size`) before the input file, then image settings such as `-background` and `-gravity`, then the
operations. When you add an action for a setting that later operations use, add its flag to `IMAGE_SETTINGS` in
`src/Karla/CommandBuilder.php`.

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

### Tests

```bash
composer run test               # all tests
composer run test:unit          # only the tests that don't need ImageMagick
composer run test:integration   # only the tests that run ImageMagick
composer run test -- --filter ConvertTest
composer run coverage           # HTML report in coverage/ (needs Xdebug or PCOV)
```

The tests run in random order, to catch tests that depend on each other. To rerun a failing order, pass the seed
PHPUnit printed: `composer run test -- --random-order-seed 1234`.

The integration tests use the first ImageMagick on your `PATH`. To test another installation, set `IMAGEMAGICK_PATH`
to the folder with its binaries, e.g. `IMAGEMAGICK_PATH=/opt/im6/bin/ composer run test`. Without ImageMagick the
integration tests are skipped locally; in CI (`CI` set) they fail instead.

### Static Analysis

```bash
composer run phpstan
```

PHPStan checks `src/` and `tests/` at level 10.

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
│   ├── Unit/           # Tests that don't need ImageMagick
│   ├── Integration/    # Tests that run the installed ImageMagick
│   ├── Support/        # Finds the ImageMagick to test against
│   ├── fixtures/       # Test images, a colour profile and captured identify output
│   └── TestCase.php    # Base class: fixtures, temp folders, command assertions
└── docs/               # Documentation site (static HTML, published to GitHub Pages)
```

## Documentation

The documentation site is plain HTML and CSS in `docs/`, with no build step. Preview it with PHP's built-in server:

```bash
php -S localhost:8080 -t docs
```

Publishing a release publishes that release's `docs/` to GitHub Pages, together with its coverage report under
`coverage/`, so the site always matches the latest release. To republish a release's site, run the CI workflow by hand
on its tag (Actions → CI/CD Pipeline → Run workflow → use workflow from the tag).
The example images in `docs/images/` were produced by running each example with Karla; regenerate an image whenever
its example changes.

## Adding New Features

1. **Write tests first** - See [Writing Tests](#writing-tests). For a new `convert` operation, add it to the operations
   in `tests/Unit/Program/ConvertTest.php` (its command on ImageMagick 6 and 7) and
   `tests/Integration/ConvertTest.php` (it runs and writes an image)
2. **Follow PSR-12** - Run `composer run cs` to check
3. **Update documentation** - Keep README and docs in sync
4. **Test on multiple platforms** - CI runs on Linux, macOS, and Windows

## Writing Tests

Tests use PHPUnit attributes, live in the `Karla\Tests` namespace and extend `Karla\Tests\TestCase`. Every test
class declares what it covers with `#[CoversClass]`; PHPUnit fails a test without it, and fails on risky tests,
warnings and deprecations.

- **Unit tests** (`tests/Unit/`) don't run ImageMagick. `self::karlaFor(6)` or `self::karlaFor(7)` gives a Karla
  instance for that version, so a test can check the command for both versions on any machine.
- **Integration tests** (`tests/Integration/`) extend `IntegrationTestCase` and run the installed ImageMagick through
  `self::karla()`. Use them for anything that depends on ImageMagick's behaviour: that a command works, the names
  ImageMagick accepts (gravity, colorspace, type, layers), and parsing its output.

Prefer a data provider over near-identical tests. Commands are compared with `assertCommand()`, which ignores the
platform-specific bin path prefix:

```php
#[Test]
#[DataProvider('versions')]
public function flipsTheImage(int $version): void
{
    $output = $this->tempDir() . '/out.png';

    $command = self::karlaFor($version)->convert()
        ->input(self::fixture('demo.jpg'))
        ->flip()
        ->output($output)
        ->getCommand();

    $arguments = $version >= 7
        ? self::demoImage() . ' -flip ' . escapeshellarg($output)
        : '-flip ' . self::demoImage() . ' ' . escapeshellarg($output);
    self::assertCommand($version, 'convert', $arguments, $command);
}
```

`self::fixture()` returns a file in `tests/fixtures/`, and `$this->tempDir()` a folder that is removed after the test.
`tests/fixtures/identify/` holds `identify` output captured from ImageMagick 7 for the `MetaData` unit tests; to
recapture it, run `magick identify [-verbose] demo.jpg` in a folder with a copy of the image.

### Path Handling

- Use forward slashes `/` even on Windows
- The `Karla` class handles platform-specific path conversion

## Common Issues

### Integration Tests Skipped: "ImageMagick was not found"

1. Verify ImageMagick is installed: `magick -version` or `convert -version`
2. Add its folder to `PATH`, or set `IMAGEMAGICK_PATH` to it

### Windows: "convert is not recognized"

Windows has a built-in `convert.exe` for disk operations. Solutions:
1. Use ImageMagick 7 (uses `magick` instead)
2. Ensure ImageMagick path comes before `C:\Windows\System32` in PATH

The tests skip any `convert` whose `-version` doesn't mention ImageMagick, so Windows' own `convert.exe` is ignored.

## Pull Request Checklist

Before submitting a pull request:

1. ✅ All tests pass: `composer run test`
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

Every pull request and every push to `master` runs:

- **Lint:** `composer validate`, PHP_CodeSniffer and PHPStan on PHP 8.6
- **Tests on Linux:** PHP 8.2 to 8.6, each with ImageMagick 6 and 7
- **Tests on macOS and Windows:** PHP 8.6 with ImageMagick 7

On PHP 8.2 and 8.3, CI installs the newest PHPUnit that version supports instead of the locked PHPUnit 13. Published
releases also publish the documentation site and the coverage report to GitHub Pages.

## Resources

- [ImageMagick Documentation](https://imagemagick.org/)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [PSR-12 Coding Standard](https://www.php-fig.org/psr/psr-12/)
- [Composer Documentation](https://getcomposer.org/doc/)

## Getting Help

- 📖 [Documentation](https://localgod.github.io/karla/)
- 🐛 [Issue Tracker](https://github.com/localgod/karla/issues)

Thank you for contributing! 🚀
