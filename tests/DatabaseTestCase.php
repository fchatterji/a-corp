<?php

namespace Tests;

use Connexion;
use MembershipService;
use OrganismService;
use PDO;
use PHPUnit\Framework\TestCase;
use Schema;

/**
 * Base class for tests that need a fresh in-memory SQLite database.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO $db;

    protected function setUp(): void
    {
        $this->db = Connexion::connect('sqlite::memory:');
        Schema::create($this->db);
        Schema::seedPossibleHours($this->db);
    }

    protected function createUser(string $email): int
    {
        $stmt = $this->db->prepare('INSERT INTO users (email, isactive) VALUES (:email, 1)');
        $stmt->execute([':email' => $email]);

        return (int) $this->db->lastInsertId();
    }

    protected function createOrganismFor(int $userId, string $name, string $role = 'creator'): int
    {
        $organismId = (new OrganismService($this->db))->createOrganism(['name' => $name]);
        (new MembershipService($this->db))->createMembership($userId, $organismId, $role);

        return $organismId;
    }

    protected function countRows(string $table): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    }
}
