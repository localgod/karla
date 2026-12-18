<?php

/**
 * Karla ImageMagick wrapper library
 *
 * PHP Version 8.2<
 *
 * @author   Johannes Skov Frandsen <jsf@greenoak.dk>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT
 * @link     https://github.com/localgod/karla Karla
 * @since    2013-05-26
 */

declare(strict_types=1);

namespace Karla\Action;

use Karla\Query;
use Karla\Action;
use Karla\Exception\InvalidArgumentException;

/**
 * Class for handling resize action
 */
class Resize implements Action
{
    /** Preserve aspect ratio */
    public const ASPECT_FILL = 'aspect_fill';

    /** Ignored aspect ratio */
    public const ASPECT_FIT = 'aspect_fit';

    /**
     * Construct a new size action
     *
     * @param int|null $width Image width
     * @param int|null $height Image height
     * @param bool $maintainAspectRatio Should we maintain aspect ratio?
     * @param bool $dontScaleUp Should we prohibit scaling up?
     * @param string $aspect How should we handle aspect ratio?
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly int|null $width,
        private readonly int|null $height,
        private readonly bool $maintainAspectRatio,
        private readonly bool $dontScaleUp,
        private readonly string $aspect = Resize::ASPECT_FIT
    ) {
        if ($width === null && $height === null) {
            $message = 'You must supply height or width or both to resize the image';
            throw new InvalidArgumentException($message);
        }
        if (!in_array($aspect, array(Resize::ASPECT_FIT, Resize::ASPECT_FILL))) {
            $message = sprintf('aspect must be "%s" or "%s".', Resize::ASPECT_FIT, Resize::ASPECT_FILL);
            throw new InvalidArgumentException($message);
        }
    }

    /**
     * Perform the resize action
     *
     * @param Query $query The query to add the action to
     *
     * @see Action::perform()
     */
    #[\Override]
    public function perform(Query $query): Query
    {
        $query->notWith('resize', Query::ARGUMENT_TYPE_INPUT);
        $query->notWith('resample', Query::ARGUMENT_TYPE_INPUT);

        $geometry = "";

        if ($this->width !== null) {
            $geometry .= $this->width;
        }

        if ($this->height !== null) {
            $geometry .= "x" . $this->height;
        }

        if ($this->aspect === Resize::ASPECT_FILL) {
            $geometry .= "^";
        }

        if ($this->dontScaleUp) {
            $geometry .= ">";
        }

        if (! $this->maintainAspectRatio) {
            $geometry .= "!";
        }
        // Double quotes keep ^, > and ! literal in both sh and the Windows command shell
        $query->setInputOption(' -resize "' . $geometry . '" ');

        return $query;
    }
}
