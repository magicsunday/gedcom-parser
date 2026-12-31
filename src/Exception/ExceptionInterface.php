<?php

/**
 * This file is part of the package magicsunday/gedcom-parser.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MagicSunday\Gedcom\Exception;

use Throwable;

/**
 * Marker interface implemented by this library's domain exceptions, so that consumers
 * can catch GEDCOM parser failures as a single group. The one exception is a
 * non-positive byte cap: that programming error raises the SPL
 * \InvalidArgumentException, which does not implement this interface.
 *
 * @author  Rico Sonntag <mail@ricosonntag.de>
 * @license https://opensource.org/licenses/MIT
 * @link    https://github.com/magicsunday/gedcom-parser/
 */
interface ExceptionInterface extends Throwable
{
}
