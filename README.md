# Karla

[![Main](https://github.com/localgod/karla/actions/workflows/php.yml/badge.svg?branch=master)](https://github.com/localgod/karla/actions/workflows/php.yml)
[![Latest Stable Version](https://poser.pugx.org/localgod/karla/v/stable)](https://packagist.org/packages/localgod/karla)
[![Total Downloads](https://poser.pugx.org/localgod/karla/downloads)](https://packagist.org/packages/localgod/karla)
[![License](https://poser.pugx.org/localgod/karla/license)](https://packagist.org/packages/localgod/karla)
[![Project Stats](https://www.openhub.net/p/Karla/widgets/project_thin_badge.gif)](https://www.openhub.net/p/Karla)
[![FOSSA Status](https://app.fossa.com/api/projects/git%2Bgithub.com%2Flocalgod%2Fkarla.svg?type=shield&issueType=license)](https://app.fossa.com/projects/git%2Bgithub.com%2Flocalgod%2Fkarla?ref=badge_shield&issueType=license)

Karla is an ImageMagick wrapper written in PHP with support for method chaining. It works with ImageMagick 6 and 7:
it detects the installed version and builds commands that version accepts.

## Requirements

- PHP 8.2+
- ImageMagick 6.x or 7.x
- [proc_open()](https://www.php.net/manual/en/function.proc-open.php) must be enabled

## Supported Versions

CI matrix tests the following combinations:

| PHP | ImageMagick 6 | ImageMagick 7 |
|-----|:-------------:|:-------------:|
| 8.2 | ✅ Linux      | ✅ Linux      |
| 8.3 | ✅ Linux      | ✅ Linux      |
| 8.4 | ✅ Linux      | ✅ Linux      |
| 8.5 | ✅ Linux      | ✅ Linux      |
| 8.6 | ✅ Linux      | ✅ Linux/macOS/Windows |

## Installation

```bash
composer require localgod/karla
```

## Getting Started

```php
use Karla\Gravity;
use Karla\ImageType;
use Karla\Karla;
use Karla\ResizeMode;
use Karla\Resource;

$karla = Karla::detect(); // the first ImageMagick on PATH, or: new Karla('/usr/local/bin/')

$karla->convert('photo.jpg')
    ->resize(800, 800, ResizeMode::Fill)
    ->gravity(Gravity::Center)
    ->crop(800, 800)
    ->quality(85)
    ->save('photo-square.jpg');

$info = $karla->identify('photo-square.jpg');
echo "{$info->width}x{$info->height} {$info->format}"; // 800x800 JPEG, for a photo larger than that
```

Edits are immutable: every method returns a new edit, so one can branch into several results. Settings such as
`gravity()` apply to the operations after them, as in ImageMagick.

```php
$photo = $karla->convert('photo.jpg')->resize(1200);
$photo->save('large.jpg');
$photo->type(ImageType::Grayscale)->save('large-gray.jpg');
```

`save()` throws a `ProcessFailedException` with ImageMagick's error when it fails. Every exception Karla throws
implements `Karla\Exception\ExceptionInterface`.

### Images from untrusted sources

Limit ImageMagick's resources, and read uploads as the format you expect instead of letting ImageMagick guess it from
the content:

```php
$karla = Karla::detect()
    ->withLimit(Resource::Memory, '256MiB')
    ->withLimit(Resource::Time, '30');

$karla->convert($upload, 'jpeg')->resize(800)->strip()->save('safe.jpg');
```

See the [documentation](https://localgod.github.io/karla/) for more examples. Upgrading from 1.x? See
[UPGRADE-2.0.md](UPGRADE-2.0.md).

## Contributing

Contributions are welcome! See [CONTRIBUTE.md](CONTRIBUTE.md) for development setup, testing guidelines, and how to submit pull requests.

## License

Karla is released under the [MIT License](LICENSE.md).

[![FOSSA Status](https://app.fossa.io/api/projects/git%2Bgithub.com%2Flocalgod%2Fkarla.svg?type=large)](https://app.fossa.io/projects/git%2Bgithub.com%2Flocalgod%2Fkarla?ref=badge_large)
