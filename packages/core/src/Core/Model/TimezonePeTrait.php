<?php

declare(strict_types=1);

namespace Greenter\Model;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use Greenter\Exception\MissingDateException;
use DateTimeZone;

trait TimezonePeTrait
{
    protected function getDateWithTimezone(?DateTimeInterface $date): DateTimeInterface
    {
        if ($date === null) {
            throw new MissingDateException('Falta la fecha de emisión (fechaEmision)');
        }

        $timezone = new DateTimeZone(TimeZonePe::DEFAULT);
        if ($date instanceof DateTime) {
            $date = clone $date;
            return $date->setTimezone($timezone);
        }

        return $date->setTimezone($timezone);
    }
}