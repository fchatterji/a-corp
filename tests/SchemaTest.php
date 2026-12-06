<?php

namespace Tests;

use PossibleHoursService;
use Schema;

final class SchemaTest extends DatabaseTestCase
{
    public function testCreateIsIdempotent(): void
    {
        Schema::create($this->db);
        Schema::seedPossibleHours($this->db);

        self::assertSame(23, $this->countRows('possiblehours'));
    }

    public function testPossibleHoursAreHalfHoursFromEightToNineteen(): void
    {
        $hours = (new PossibleHoursService($this->db))->getPossibleHours();

        self::assertSame(['id' => 1, 'hour' => '08:00'], $hours[0]);
        self::assertSame('08:30', $hours[1]['hour']);
        self::assertSame(['id' => 23, 'hour' => '19:00'], $hours[22]);
    }
}
