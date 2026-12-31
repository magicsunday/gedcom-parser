<?php

/**
 * This file is part of the package magicsunday/gedcom-parser.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MagicSunday\Gedcom\Exception;

use InvalidArgumentException;

/**
 * Thrown when a plain-file stream's name does not end in the letters `ged` (in any
 * letter case). The check compares the last three letters of the stream URI and
 * applies to plain-file streams only; other stream wrappers are not checked.
 *
 * @author  Rico Sonntag <mail@ricosonntag.de>
 * @license https://opensource.org/licenses/MIT
 * @link    https://github.com/magicsunday/gedcom-parser/
 */
final class UnsupportedFileException extends InvalidArgumentException implements ExceptionInterface
{
}
