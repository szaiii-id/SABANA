<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Base class for expected business-rule failures.
 *
 * Only DomainException messages may be returned to API clients. Any other
 * throwable is reported and rendered as a generic 500 response.
 */
class DomainException extends RuntimeException {}
