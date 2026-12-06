<?php

namespace Tests;

use MembershipService;
use OrganismService;
use SalleService;
use SettingService;

final class OrganismServiceTest extends DatabaseTestCase
{
    public function testUserOnlySeesTheirOrganisms(): void
    {
        $alice = $this->createUser('alice@example.com');
        $bob = $this->createUser('bob@example.com');
        $mine = $this->createOrganismFor($alice, 'A-corp');
        $this->createOrganismFor($bob, 'B-corp');
        $shared = $this->createOrganismFor($bob, 'Shared');
        (new MembershipService($this->db))->createMembership($alice, $shared, 'member');

        $list = (new OrganismService($this->db))->getOrganismListByUser($alice);

        self::assertSame([$mine, $shared], array_map('intval', array_column($list, 'id')));
        self::assertSame(['creator', 'member'], array_column($list, 'role'));
    }

    public function testCreateUsesDefaultNameAndReturnsId(): void
    {
        $service = new OrganismService($this->db);

        $first = $service->createOrganism(['name' => '  ']);
        $second = $service->createOrganism(['name' => 'Second', 'logo' => 'https://example.com/logo.png']);

        self::assertSame($first + 1, $second);
        $names = $this->db->query('SELECT name FROM organism ORDER BY id')->fetchAll(\PDO::FETCH_COLUMN);
        self::assertSame(['default', 'Second'], $names);
    }

    public function testUpdate(): void
    {
        $alice = $this->createUser('alice@example.com');
        $id = $this->createOrganismFor($alice, 'A-corp');

        (new OrganismService($this->db))->updateOrganism($id, ['name' => 'A-corp SA', 'logo' => 'logo.png']);

        $organism = (new OrganismService($this->db))->getOrganismListByUser($alice)[0];
        self::assertSame(['A-corp SA', 'logo.png'], [$organism['name'], $organism['logo']]);
    }

    public function testDefaultOrganismIsTheFirstMembership(): void
    {
        $alice = $this->createUser('alice@example.com');
        $service = new OrganismService($this->db);

        self::assertSame(0, $service->findDefaultOrganismId($alice));

        $first = $this->createOrganismFor($alice, 'First');
        $this->createOrganismFor($alice, 'Second');

        self::assertSame($first, $service->findDefaultOrganismId($alice));
    }

    public function testDeleteCascadesToRoomsSettingsAndMemberships(): void
    {
        $alice = $this->createUser('alice@example.com');
        $id = $this->createOrganismFor($alice, 'A-corp');
        (new SalleService($this->db))->createSalle($id, ['name' => 'Bleue', 'places' => 4]);
        (new SettingService($this->db))->createSetting($id, 'startDay', 'monday');

        (new OrganismService($this->db))->deleteOrganism($id);

        foreach (['organism', 'salle', 'setting', 'membership'] as $table) {
            self::assertSame(0, $this->countRows($table), $table);
        }
    }

    public function testRoles(): void
    {
        $alice = $this->createUser('alice@example.com');
        $bob = $this->createUser('bob@example.com');
        $id = $this->createOrganismFor($alice, 'A-corp');
        $memberships = new MembershipService($this->db);
        $memberships->createMembership($bob, $id, 'member');

        self::assertSame('creator', $memberships->getRole($alice, $id));
        self::assertSame('member', $memberships->getRole($bob, $id));
        self::assertFalse($memberships->isMember($bob, $id + 1));
        self::assertSame(
            ['alice@example.com', 'bob@example.com'],
            array_column($memberships->getMembershipListByOrganism($id), 'email'),
        );
    }
}
