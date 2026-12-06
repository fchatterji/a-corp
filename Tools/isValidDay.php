<?php

/**
 * Check that $day is a real calendar date written as YYYY-MM-DD.
 */
function isValidDay(mixed $day): bool
{
    if (!is_string($day)) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);

    return $date !== false && $date->format('Y-m-d') === $day;
}
