<?php

class OrganismService
{
    /* Organism service: an organism (group) owns rooms, reservations and settings */

    private PDO $connection;

    public function __construct(?PDO $connection = null)
    {
        $this->connection = $connection ?? Connexion::init();
    }

    /**
     * Organisms the user is a member of, with the user's role.
     *
     * @return list<array<string, mixed>>
     */
    public function getOrganismListByUser(int $userId): array
    {
        $stmt = $this->connection->prepare('
            SELECT organism.id, organism.name, organism.logo, membership.role
            FROM organism
            JOIN membership ON organism.id = membership.organismId
            WHERE membership.userId = :userId
            ORDER BY organism.id
        ');
        $stmt->execute([':userId' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create an organism and return its id.
     *
     * @param array<string, mixed> $input name, logo
     */
    public function createOrganism(array $input): int
    {
        $stmt = $this->connection->prepare('
            INSERT INTO organism (name, logo)
            VALUES (:name, :logo)
        ');
        $stmt->execute([
            ':name' => trim((string) ($input['name'] ?? '')) ?: 'default',
            ':logo' => trim((string) ($input['logo'] ?? '')),
        ]);

        return (int) $this->connection->lastInsertId();
    }

    /**
     * @param array<string, mixed> $input name, logo
     */
    public function updateOrganism(int $organismId, array $input): void
    {
        $stmt = $this->connection->prepare('
            UPDATE organism
            SET name = :name, logo = :logo
            WHERE id = :organismId
        ');
        $stmt->execute([
            ':organismId' => $organismId,
            ':name' => trim((string) ($input['name'] ?? '')) ?: 'default',
            ':logo' => trim((string) ($input['logo'] ?? '')),
        ]);
    }

    public function deleteOrganism(int $organismId): void
    {
        $stmt = $this->connection->prepare('DELETE FROM organism WHERE id = :organismId');
        $stmt->execute([':organismId' => $organismId]);
    }

    /**
     * The organism to open after login: the user's first organism, or 0 if none.
     */
    public function findDefaultOrganismId(int $userId): int
    {
        $stmt = $this->connection->prepare('
            SELECT MIN(organismId)
            FROM membership
            WHERE userId = :userId
        ');
        $stmt->execute([':userId' => $userId]);

        return (int) $stmt->fetchColumn();
    }
}
