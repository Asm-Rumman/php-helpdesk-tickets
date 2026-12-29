<?php
declare(strict_types=1);

namespace Helpdesk;

use RuntimeException;

/** Thrown when user input or a state change is not valid. */
final class ValidationException extends RuntimeException
{
}
