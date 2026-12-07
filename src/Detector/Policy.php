<?php

declare(strict_types=1);

namespace ClauseEight\AtoRedact\Detector;

enum Policy
{
    /** Masked whenever the check passes. */
    case Always;

    /** Masked unless a word for a business reference (order, trace, timestamp) labels it and no keyword does. */
    case UnlessReference;

    /** Masked only with one of the detector's keywords just before it: the check alone passes too many numbers. */
    case WithKeyword;
}
