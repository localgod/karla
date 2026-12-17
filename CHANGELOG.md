# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed
- With ImageMagick 7, most `convert` operations (resize, crop, flip, flop, rotate, polaroid, strip, flatten, `raw()` and
  more) failed with "no images found", because their options were placed before the input file. Options now follow the
  input file on ImageMagick 7, with settings such as `-background` ahead of the operations that use them, as ImageMagick
  6 applies them. ImageMagick 6 commands are unchanged.
- On Windows, `resize()` with its default "don't enlarge" flag wrote an unreadable file, because the command shell read
  `>` as an output redirect, and `resample()` wrote no file, because single quotes aren't stripped there. Both geometries
  are now double-quoted, which works in both shells.

### Changed
- Requires PHP 8.2 or later. The previous `^8.0` constraint was incorrect: the library already used PHP 8.1 syntax.
- Tested on PHP 8.2 to 8.6.


## [1.2.0]

### Added
- Public constructor for `Karla`: you can now instantiate directly with `new Karla($binPath, $cache)`.
- `Convert::input()` method as the preferred alternative to `in()`.
- `Convert::output()` method as the preferred alternative to `out()`.

### Deprecated
- `Karla::perform()` static factory method is deprecated since 1.2.0 and will be removed in 2.0.0.
  Migrate by replacing `Karla::perform($binPath)` with `new Karla($binPath)`.
- `Convert::in()` is deprecated since 1.2.0 and will be removed in 2.0.0. Use `input()` instead.
- `Convert::out()` is deprecated since 1.2.0 and will be removed in 2.0.0. Use `output()` instead.

### Changed
- `Karla::perform()` no longer caches a singleton instance; each call returns a fresh object.

## [1.1.0]

### Added
- ImageMagick 7 support with automatic version detection and cross-platform compatibility (Windows, macOS, Linux)
- Comprehensive test coverage for `Color`, `Query`, `Support`, and `Cache\File` classes (63 new tests)
- Automatic ImageMagick path detection in test bootstrap
- `TestHelper` utility class for platform-aware test assertions

### Fixed
- `Color::validColorName()` regex anchoring bug preventing proper color validation
- `Query::prepareOptions()` not removing empty strings from options array
- `MetaData::parseVerbose()` missing return statement causing TypeError
- `Cache::setCache()` type inconsistency (parameter changed from `string` to `array<string>`)
- PHPUnit 10 compatibility and cross-platform test issues

### Changed
- Upgraded PHPUnit from 9.6.x to stable 10.5.60
- Modernized PHPDoc annotations for PHP 8.4 compatibility
- Updated test expectations to match new test data

## [1.0.2] - 2024-07-15

### Changed
- Updated to support PHP 8.4

## [1.0.1] - 2021-05-17

### Added
- PSR-12 coding standard compliance
- Strict type checking implementation
- Cross-platform build support (Ubuntu, macOS, Windows)

### Changed
- Refactored to support latest PHPUnit
- Moved unit tests to new location
- Updated to PHP 8 support

### Removed
- Dropped support for PHP versions prior to 8.0

## [1.0.0] - 2016-05-15

### Added
- First stable release after 4 years of development
- Complete ImageMagick wrapper functionality

[Unreleased]: https://github.com/localgod/karla/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/localgod/karla/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/localgod/karla/compare/v1.0.2...v1.1.0
[1.0.2]: https://github.com/localgod/karla/releases/tag/v1.0.2
[1.0.1]: https://github.com/localgod/karla/releases/tag/v1.0.1
[1.0.0]: https://github.com/localgod/karla/releases/tag/v1.0.0
