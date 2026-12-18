# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.0.0] - 2026-12-18

A redesign; see [UPGRADE-2.0.md](UPGRADE-2.0.md) for how each 1.x call maps to 2.0.

### Added
- `Karla::detect()` finds ImageMagick on `PATH`.
- `Karla::withLimit()` limits ImageMagick's memory, time, image size and more for every command.
- `convert($input, $format)`, `save($output, $format)` and `identify($file, $format)` pin the file format instead of
  letting ImageMagick guess it from the content.
- `Composite::offset()`, `Convert::readDensity()` and `Convert::readSize()`.
- `Karla::supports(Listing $listing, string $name)` checks names against the installation's lists, read once per
  instance.
- A `Process\ProcessRunner` can be passed to `new Karla()` to log, fake or redirect commands.

### Changed
- Edits are immutable: `$karla->convert('in.jpg')->resize(800)->save('out.jpg')` replaces
  `convert()->input()->...->output()->execute()`, and every method returns a new edit.
- `save()` throws `ProcessFailedException` with ImageMagick's error output and exit code. `execute()` returned the
  output path even when ImageMagick failed.
- Commands run as argument lists through `proc_open()`, without a shell. `shell_exec()` is no longer needed.
- Options after the input run in call order, as in ImageMagick, and an operation can be used more than once.
  ImageMagick 6 and 7 get the same argument order.
- `Gravity`, `ImageType`, `ResizeMode` and `Version` enums replace strings, integers and boolean flags.
- `identify()` returns a readonly `ImageInfo`, read with `identify -format`, instead of parsing `identify` output.
- `composite($base, $overlay)` takes both images up front.

### Removed
- Caching (`Cache`, `Cache\File`). Its key ignored the input's content, so it could serve stale results.
- `Karla::perform()`, `Convert::in()`/`out()`, `execute()`/`executeWithResult()` and `getCommand()`.
- `Query`, `CommandBuilder`, `Action\*`, `Support`, `Color`, `MetaData`, `PathValidator`, `Platform`, `Program\*`
  and `CommandResult`, and the `BadMethodCallException`, `LogicException` and `RangeException` exceptions.
- Karla's own colour validation, which only knew 17 CSS colour names. ImageMagick reports invalid colours when saving.

## [1.2.0] - 2026-12-18

### Added
- Public constructor for `Karla`: create an instance with `new Karla($binPath, $cache, $version)`.
- Optional `$version` argument (`6` or `7`) for `new Karla()` and `Karla::perform()`, which skips ImageMagick version
  detection.
- `Convert::input()` and `Convert::output()`, replacing `in()` and `out()`.
- `executeWithResult()`, which returns a `CommandResult` with the command's `output`, `error` and `exitCode`, plus
  `isSuccess()` and `getOutputOrThrow()`.
- `Composite` works: `changefile()`, `basefile()` and `outputfile()` take the images, `gravity()` and `dissolve()` set
  how they are combined, and `execute()` writes the result and returns its path. It runs `convert`'s `-composite`
  operator (`magick` on ImageMagick 7) rather than the `composite` tool, which swaps its images since ImageMagick
  7.1.2-37; options added with `raw()` are settings for that operator, such as `-geometry +10+10`.

- Exceptions implement `Karla\Exception\ExceptionInterface`, so `catch (ExceptionInterface $e)` catches anything Karla
  throws. They extend the SPL exceptions thrown before (`InvalidArgumentException`, `BadMethodCallException`, ...), so
  existing catch blocks keep working.

### Changed
- Requires PHP 8.2 or later. The previous `^8.0` constraint was incorrect: the library already used PHP 8.1 syntax.
- Commands run through `proc_open()`, so ImageMagick's error output is captured separately from its normal output.
  `proc_open()` must be enabled, as well as `shell_exec()`.
- `Karla::perform()` no longer caches a singleton instance; each call returns a new object.
- `Composite::basefile()`, `changefile()` and `outputfile()` now require a file path. They were placeholders that did
  nothing.
- Tested on PHP 8.2 to 8.6.

### Deprecated
- On PHP 8.4 and later, calling a deprecated method triggers a deprecation notice (`#[\Deprecated]`).
- `Karla::perform()` will be removed in 2.0.0. Replace `Karla::perform($binPath)` with `new Karla($binPath)`.
- `Convert::in()` will be removed in 2.0.0. Use `input()` instead.
- `Convert::out()` will be removed in 2.0.0. Use `output()` instead.

### Fixed
- With ImageMagick 7, most `convert` operations (resize, crop, flip, flop, rotate, polaroid, strip, flatten, `raw()` and
  more) failed with "no images found", because their options were placed before the input file. Options now follow the
  input file on ImageMagick 7, with settings such as `-background` ahead of the operations that use them, as ImageMagick
  6 applies them. ImageMagick 6 commands are unchanged.
- On Windows, every command failed when ImageMagick was installed in a folder with a space in its path, such as the
  default `C:\Program Files\ImageMagick-7...`. The binary path is now quoted.
- On Windows, `resize()` with its default "don't enlarge" flag wrote an unreadable file, because the command shell read
  `>` as an output redirect, and `resample()` wrote no file, because single quotes aren't stripped there. Both geometries
  are now double-quoted, which works in both shells.
- `MetaData` converted a resolution in pixels per centimetre to pixels per inch by dividing by 2.54 instead of
  multiplying, so 118 px/cm was reported as 46 ppi instead of 300.
- With a cache, `Convert::execute()` removed the output file with `rm`, which doesn't exist on Windows, and didn't reset
  the query when the result came from the cache. It now deletes the file with PHP and honours `$reset` in both cases.
- `Karla::raw()` with an unknown program name said "ImageMagick could not be located at specified path"; it now names
  the program.
- `MetaData` from ImageMagick 7's verbose output had an empty file name, so `getHash()` failed. ImageMagick 7 prints
  the name under `Filename:` rather than after `Image:`.
- `MetaData` from plain `identify` output misread every property of a file whose name contains a space (the format
  became empty and the depth 100).
- `MetaData` from verbose output reported a resolution width of 0 for an image without a resolution; both width and
  height are now `null`, as for plain output.
- `Convert::output()` with a null byte in the file name threw PHP's `ValueError` instead of the documented
  `InvalidArgumentException`.
- On Linux and macOS, Karla added its bin path to the end of `PATH`, so an ImageMagick elsewhere on `PATH` ran instead
  of the one in the configured folder. The bin path now comes first, and a path with spaces is quoted.
- `type()` with an unknown type said "The supplied colorspace (...)"; it now says "type".
- Version detection gave up when a `magick` that isn't ImageMagick was in the bin path, instead of trying `convert`.
- Calling `size()` after `resize()` threw "'size()' can only be called once", because the check for an option that
  was already set matched any part of an option. It now compares whole flags.
- `Convert::input()` ignored a read-only input file, so the command then failed with "without an input file". It
  only needs to be readable.
- On ImageMagick 6, `Support::gravity()` always rejected names for `Composite`. `composite` can't list gravities, and
  the fallback to `convert` built an invalid path from the command prefix, so it ran `composite -list` anyway.

### Security
- File paths in commands are escaped with `escapeshellarg()`, so a file name can no longer inject shell commands.
- Input files, `identify()` files and colour profile paths are resolved to absolute paths. A path that contains a null
  byte or doesn't exist throws an `InvalidArgumentException`.

## [1.1.0] - 2025-12-18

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

## [1.0.2] - 2025-07-15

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

[Unreleased]: https://github.com/localgod/karla/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/localgod/karla/compare/v1.2.0...v2.0.0
[1.2.0]: https://github.com/localgod/karla/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/localgod/karla/compare/v1.0.2...v1.1.0
[1.0.2]: https://github.com/localgod/karla/releases/tag/v1.0.2
[1.0.1]: https://github.com/localgod/karla/releases/tag/v1.0.1
[1.0.0]: https://github.com/localgod/karla/releases/tag/v1.0.0
