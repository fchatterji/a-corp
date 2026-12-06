<?php

class PossibleHoursService
{
    /* Possible hours: the time slots a reservation can start or end at */

    private PDO $connection;

    public function __construct(?PDO $connection = null)
    {
        $this->connection = $connection ?? Connexion::init();
    }

    /**
     * All possible hours, formatted as HH:MM.
     *
     * @return list<array{id: int, hour: string}>
     */
    public function getPossibleHours(): array
    {
        $rows = $this->connection->query('SELECT id, hour FROM possiblehours ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'hour' => substr((string) $row['hour'], 0, 5)],
            $rows,
        );
    }
}
