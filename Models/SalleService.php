<?php

class SalleService
{
    /* Service for salle (meeting room) entities */

    private PDO $connection;

    public function __construct(?PDO $connection = null)
    {
        $this->connection = $connection ?? Connexion::init();
    }

    /**
     * Rooms of an organism, sorted by name.
     *
     * @return list<array<string, mixed>>
     */
    public function getSalleList(int $organismId): array
    {
        $stmt = $this->connection->prepare('
            SELECT id, name, places, adress, image, organismId
            FROM salle
            WHERE organismId = :organismId
            ORDER BY name
        ');
        $stmt->execute([':organismId' => $organismId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * A single room of an organism, or null.
     *
     * @return array<string, mixed>|null
     */
    public function getSalleByIdAndOrganism(int $organismId, int $salleId): ?array
    {
        $stmt = $this->connection->prepare('
            SELECT id, name, places, adress, image, organismId
            FROM salle
            WHERE id = :salleId AND organismId = :organismId
        ');
        $stmt->execute([':salleId' => $salleId, ':organismId' => $organismId]);
        $salle = $stmt->fetch(PDO::FETCH_ASSOC);

        return $salle === false ? null : $salle;
    }

    /**
     * @param array<string, mixed> $input name, places, adress, image
     */
    public function createSalle(int $organismId, array $input): void
    {
        $stmt = $this->connection->prepare('
            INSERT INTO salle (name, places, adress, image, organismId)
            VALUES (:name, :places, :adress, :image, :organismId)
        ');
        $stmt->execute(self::params($input) + [':organismId' => $organismId]);
    }

    /**
     * @param array<string, mixed> $input name, places, adress, image
     */
    public function updateSalle(int $organismId, int $salleId, array $input): void
    {
        $stmt = $this->connection->prepare('
            UPDATE salle
            SET name = :name, places = :places, adress = :adress, image = :image
            WHERE id = :salleId AND organismId = :organismId
        ');
        $stmt->execute(self::params($input) + [':salleId' => $salleId, ':organismId' => $organismId]);
    }

    public function deleteSalle(int $organismId, int $salleId): void
    {
        $stmt = $this->connection->prepare('DELETE FROM salle WHERE id = :salleId AND organismId = :organismId');
        $stmt->execute([':salleId' => $salleId, ':organismId' => $organismId]);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string>
     */
    private static function params(array $input): array
    {
        return [
            ':name' => trim((string) ($input['name'] ?? '')),
            ':places' => max(0, (int) ($input['places'] ?? 0)),
            ':adress' => trim((string) ($input['adress'] ?? '')),
            ':image' => trim((string) ($input['image'] ?? '')),
        ];
    }
}
