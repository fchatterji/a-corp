<?php

class ReservationService
{
    /* Service for reservation entities */

    private PDO $connection;
    private SalleService $salleService;

    public function __construct(?PDO $connection = null)
    {
        $this->connection = $connection ?? Connexion::init();
        $this->salleService = new SalleService($this->connection);
    }

    /**
     * Reservations of an organism on a given day, with room and start hour.
     *
     * @return list<array<string, mixed>>
     */
    public function getReservationsByDayAndOrganism(int $organismId, string $day): array
    {
        $stmt = $this->connection->prepare('
            SELECT reservation.id, reservation.salleId, reservation.day, reservation.startHourId,
                reservation.endHourId, reservation.numGuests, reservation.userId, reservation.title,
                salle.name, salle.places, possiblehours.hour
            FROM reservation
            JOIN salle ON salle.id = reservation.salleId
            JOIN possiblehours ON possiblehours.id = reservation.startHourId
            WHERE reservation.day = :day
            AND reservation.organismId = :organismId
        ');
        $stmt->execute([':day' => $day, ':organismId' => $organismId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * True when the room already has a reservation overlapping [start, end).
     * $ignoreId excludes the reservation being updated.
     */
    public function isAlreadyBooked(int $organismId, int $salleId, string $day, int $startHourId, int $endHourId, int $ignoreId = 0): bool
    {
        $stmt = $this->connection->prepare('
            SELECT COUNT(*)
            FROM reservation
            WHERE startHourId < :endHourId
            AND endHourId > :startHourId
            AND day = :day
            AND salleId = :salleId
            AND id != :id
            AND organismId = :organismId
        ');
        $stmt->execute([
            ':startHourId' => $startHourId,
            ':endHourId' => $endHourId,
            ':day' => $day,
            ':salleId' => $salleId,
            ':id' => $ignoreId,
            ':organismId' => $organismId,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Create a reservation for $userId.
     *
     * @param array<string, mixed> $input salleId, day, startHourId, endHourId, numGuests, title
     * @return array{error: bool, message: string}
     */
    public function createReservation(int $organismId, int $userId, array $input): array
    {
        $data = $this->validate($organismId, $input, 0);
        if (is_string($data)) {
            return ['error' => true, 'message' => $data];
        }

        $stmt = $this->connection->prepare('
            INSERT INTO reservation (salleId, day, startHourId, endHourId, numGuests, userId, title, organismId)
            VALUES (:salleId, :day, :startHourId, :endHourId, :numGuests, :userId, :title, :organismId)
        ');
        $stmt->execute($data + [':userId' => $userId, ':organismId' => $organismId]);

        return ['error' => false, 'message' => 'La réservation a bien été créée.'];
    }

    /**
     * Update a reservation. Only its author can change it.
     *
     * @param array<string, mixed> $input salleId, day, startHourId, endHourId, numGuests, title
     * @return array{error: bool, message: string}
     */
    public function updateReservation(int $organismId, int $userId, int $reservationId, array $input): array
    {
        if (!$this->isOwnedBy($organismId, $userId, $reservationId)) {
            return ['error' => true, 'message' => 'Vous ne pouvez pas modifier les réservations des autres utilisateurs.'];
        }

        $data = $this->validate($organismId, $input, $reservationId);
        if (is_string($data)) {
            return ['error' => true, 'message' => $data];
        }

        $stmt = $this->connection->prepare('
            UPDATE reservation
            SET salleId = :salleId,
                day = :day,
                startHourId = :startHourId,
                endHourId = :endHourId,
                numGuests = :numGuests,
                title = :title
            WHERE id = :reservationId
        ');
        $stmt->execute($data + [':reservationId' => $reservationId]);

        return ['error' => false, 'message' => 'La réservation a bien été mise à jour.'];
    }

    /**
     * Delete a reservation. Only its author can delete it.
     */
    public function deleteReservation(int $organismId, int $userId, int $reservationId): bool
    {
        $stmt = $this->connection->prepare('
            DELETE FROM reservation
            WHERE id = :reservationId AND organismId = :organismId AND userId = :userId
        ');
        $stmt->execute([':reservationId' => $reservationId, ':organismId' => $organismId, ':userId' => $userId]);

        return $stmt->rowCount() > 0;
    }

    private function isOwnedBy(int $organismId, int $userId, int $reservationId): bool
    {
        $stmt = $this->connection->prepare('
            SELECT COUNT(*)
            FROM reservation
            WHERE id = :reservationId AND organismId = :organismId AND userId = :userId
        ');
        $stmt->execute([':reservationId' => $reservationId, ':organismId' => $organismId, ':userId' => $userId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Validate reservation input.
     *
     * @param array<string, mixed> $input
     * @return array<string, int|string>|string query parameters, or an error message
     */
    private function validate(int $organismId, array $input, int $reservationId): array|string
    {
        $day = $input['day'] ?? '';
        $salleId = (int) ($input['salleId'] ?? 0);
        $startHourId = (int) ($input['startHourId'] ?? 0);
        $endHourId = (int) ($input['endHourId'] ?? 0);
        $numGuests = (int) ($input['numGuests'] ?? 0);
        $title = trim((string) ($input['title'] ?? ''));

        if (!isValidDay($day)) {
            return "Le format de jour choisi n'est pas valide.";
        }

        if ($startHourId >= $endHourId) {
            return 'La date de début intervient après la date de fin.';
        }

        if (!$this->hourExists($startHourId) || !$this->hourExists($endHourId)) {
            return "L'horaire choisi n'est pas valide.";
        }

        if ($this->salleService->getSalleByIdAndOrganism($organismId, $salleId) === null) {
            return "La salle choisie n'existe pas.";
        }

        if ($numGuests < 1) {
            return 'Le nombre de personnes doit être au moins 1.';
        }

        if ($this->isAlreadyBooked($organismId, $salleId, $day, $startHourId, $endHourId, $reservationId)) {
            return 'Ce créneau est déjà réservé.';
        }

        return [
            ':salleId' => $salleId,
            ':day' => $day,
            ':startHourId' => $startHourId,
            ':endHourId' => $endHourId,
            ':numGuests' => $numGuests,
            ':title' => $title,
        ];
    }

    private function hourExists(int $hourId): bool
    {
        $stmt = $this->connection->prepare('SELECT COUNT(*) FROM possiblehours WHERE id = :id');
        $stmt->execute([':id' => $hourId]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
