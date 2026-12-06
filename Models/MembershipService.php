<?php

class MembershipService
{
    /* Membership service: links users to organisms with a role */

    private PDO $connection;

    public function __construct(?PDO $connection = null)
    {
        $this->connection = $connection ?? Connexion::init();
    }

    public function createMembership(int $userId, int $organismId, string $role): void
    {
        $stmt = $this->connection->prepare('
            INSERT INTO membership (userId, organismId, role)
            VALUES (:userId, :organismId, :role)
        ');
        $stmt->execute([':userId' => $userId, ':organismId' => $organismId, ':role' => $role]);
    }

    /**
     * Members of an organism, with their e-mail address.
     *
     * @return list<array<string, mixed>>
     */
    public function getMembershipListByOrganism(int $organismId): array
    {
        $stmt = $this->connection->prepare('
            SELECT membership.id, membership.userId, membership.role, users.email
            FROM membership
            LEFT JOIN users ON users.id = membership.userId
            WHERE membership.organismId = :organismId
            ORDER BY membership.id
        ');
        $stmt->execute([':organismId' => $organismId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Role of a user in an organism, or null when the user is not a member.
     */
    public function getRole(int $userId, int $organismId): ?string
    {
        $stmt = $this->connection->prepare('
            SELECT role
            FROM membership
            WHERE userId = :userId AND organismId = :organismId
        ');
        $stmt->execute([':userId' => $userId, ':organismId' => $organismId]);
        $role = $stmt->fetchColumn();

        return $role === false ? null : (string) $role;
    }

    public function isMember(int $userId, int $organismId): bool
    {
        return $this->getRole($userId, $organismId) !== null;
    }
}
