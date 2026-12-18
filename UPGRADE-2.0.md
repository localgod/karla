# Upgrading from 1.x to 2.0

Karla 2.0 is a redesign. The operations and their names are mostly the same, but:

- **An edit is described first and run when you call `save()`.** `$karla->convert('in.jpg')->resize(800)->save('out.jpg')`
  replaces `convert()->input()->…->output()->execute()`. Edits are immutable: every method returns a new edit.
- **Failures throw.** `save()` throws a `ProcessFailedException` with ImageMagick's error. In 1.x, `execute()` returned
  the output path even when nothing was written.
- **Commands run without a shell,** as an argument list. Options passed to `raw()` are one argument per string.
- **Settings apply to the operations after them,** as in ImageMagick, so call `gravity()` before `crop()`. An operation
  can be used more than once; 1.x threw "can only be called once".
- **Enums replace strings** where ImageMagick's values are fixed: `Gravity`, `ImageType`, `ResizeMode`, `Version`.
- **Caching is removed.** Cache results in your application, for example keyed by the input file's hash.
- **`identify()` returns an `ImageInfo`,** read with `identify -format`, instead of a `MetaData` parsed from text.
- `shell_exec()` is no longer needed; `proc_open()` is.

## Creating Karla

| 1.x | 2.0 |
|---|---|
| `new Karla('/usr/bin/')` | `new Karla('/usr/bin/')` or `Karla::detect()` (the first ImageMagick on `PATH`) |
| `new Karla($binPath, null, 7)` | `new Karla($binPath, Version::Seven)` |
| `new Karla($binPath, new Cache\File($dir))` | Removed: cache in your application |
| `Karla::perform($binPath)` | `new Karla($binPath)` |
| `$karla->raw('identify', '-list format')` | `$karla->raw(Tool::Identify, '-list', 'format')->output` |

## Converting

| 1.x | 2.0 |
|---|---|
| `$karla->convert()->input('in.jpg')` or `->in('in.jpg')` | `$karla->convert('in.jpg')` |
| `->output('out.png')->execute()` or `->out()…` | `->save('out.png')`, which returns the path |
| `->executeWithResult()` | `->save()`; on failure, `ProcessFailedException::$result` has the output, error and exit code |
| `->getCommand()` | `->command('out.png')`, a `Command` with the argument list; cast it to a string to log it |
| `->resize($w, $h)` | `->resize($w, $h)` (fits, never enlarges, as before) |
| `->resize($w, $h, false)` (ignore aspect ratio) | `->resize($w, $h, ResizeMode::Stretch)` |
| `->resize($w, $h, true, false)` (allow enlarging) | `->resize($w, $h, enlarge: true)` |
| `->resize($w, $h, true, true, Resize::ASPECT_FILL)` | `->resize($w, $h, ResizeMode::Fill)` |
| `->rotate($degrees)` (white corners) | `->rotate($degrees, 'white')`; without a colour the corners use ImageMagick's default |
| `->bordercolor($color)` | `->borderColor($color)` |
| `->gravity('center')` | `->gravity(Gravity::Center)` |
| `->type('Grayscale')` | `->type(ImageType::Grayscale)` |
| `->quality(80, 'jpeg')` | `->quality(80)` (1 to 100) |
| `->polaroid($angle)` (0 to 360) | `->polaroid($angle)` (-360 to 360); call `borderColor()` and `background()` before it |
| `->density($x, $y)` | `->density($x, $y)` (stored in the output) |
| `->density($x, $y, false)` | `->readDensity($x, $y)` (for reading PDFs and SVGs) |
| `->size($w, $h)` | `->readSize($w, $h)` |
| `->resample($w, $h, $originalX, $originalY)` | `->readDensity($originalX, $originalY)->resample($w, $h)` |
| `->profile($path)` | `->addProfile($path)` |
| `->profile('', 'sRGB.icc')` | `->addProfile('/path/to/sRGB.icc')`: ImageMagick reads profiles from files, so the 1.x form only worked with that file in the working directory |
| `->changeProfile($from, $to)` | `->addProfile($from)->addProfile($to)` |
| `->raw('-vignette 5x65000 -blur 0x2')` | `->raw('-vignette', '5x65000')->raw('-blur', '0x2')` |
| `->raw('-strip', false)` (output option) | `->raw('-strip')`: options after the input run in call order |

`flip()`, `flop()`, `flatten()`, `strip()`, `crop()`, `sepia()`, `background()`, `colorspace()`, `layers()` and
`removeProfile()` work as before. Colours are no longer checked by Karla; ImageMagick reports an invalid colour when
saving.

## Identifying

| 1.x | 2.0 |
|---|---|
| `$karla->identify()->in($file)->execute(true, false)` | `$karla->identify($file)` |
| `getWidth()`, `getHeight()`, `getGeometry()` | `$info->width`, `$info->height` |
| `getFormat()` (`'jpeg'`) | `$info->format` (`'JPEG'`, ImageMagick's name) |
| `getDepth()`, `getColorspace()` (`'srgb'`) | `$info->depth`, `$info->colorspace` (`'sRGB'`) |
| `getResolutionWidth()`, `getResolutionHeight()`, `getUnit()` | `$info->resolution?->x`, `->y`, `->unit`; `->inPixelsPerInch()` converts |
| `getHash()` | `md5_file($info->path)` |
| `$karla->identify()->in($file)->execute()` (text) | `$karla->raw(Tool::Identify, $file)->output` |
| `verbose()`, `listRaw()` | `$karla->raw(Tool::Identify, '-verbose', $file)->output` |

## Combining images

| 1.x | 2.0 |
|---|---|
| `composite()->changefile($logo)->basefile($photo)->outputfile($out)->execute()` | `composite($photo, $logo)->save($out)` |
| `->gravity('southeast')` | `->gravity(Gravity::SouthEast)` |
| `->dissolve(60)` | `->dissolve(60)` |
| | `->offset($x, $y)` moves the overlay away from its gravity |

## Removed classes

`Query`, `CommandBuilder`, `Action` and `Action\*`, `Cache` and `Cache\File`, `Color`, `MetaData`, `PathValidator`,
`Platform`, `Program` and `Program\*`, `Support` (use `Karla::supports(Listing $listing, string $name)`), and
`CommandResult` (now `Process\ProcessResult`). The exceptions `BadMethodCallException`, `LogicException` and
`RangeException` are no longer thrown; invalid arguments throw `InvalidArgumentException`.

## New in 2.0

- `Karla::detect()` finds ImageMagick on `PATH`.
- `Karla::withLimit(Resource $resource, string $limit)` limits memory, time and more for every command.
- `convert($input, $format)` and `save($output, $format)` pin the file format, instead of letting ImageMagick guess it
  from the content. Both are recommended for images from untrusted sources.
- A `Process\ProcessRunner` can be passed to `new Karla()` to log, fake or redirect the commands Karla runs.
