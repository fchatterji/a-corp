<?php

namespace Tests;

use SalleService;

final class SalleServiceTest extends DatabaseTestCase
{
    private SalleService $salles;
    private int $organism;
    private int $otherOrganism;

    protected function setUp(): void
    {
        parent::setUp();
        $this->salles = new SalleService($this->db);
        $this->organism = $this->createOrganismFor($this->createUser('alice@example.com'), 'A-corp');
        $this->otherOrganism = $this->createOrganismFor($this->createUser('bob@example.com'), 'B-corp');
    }

    public function testListIsScopedAndSortedByName(): void
    {
        $this->salles->createSalle($this->organism, ['name' => 'Rouge', 'places' => '4', 'adress' => '1 rue A']);
        $this->salles->createSalle($this->organism, ['name' => 'Bleue', 'places' => '10']);
        $this->salles->createSalle($this->otherOrganism, ['name' => 'Verte', 'places' => '6']);

        $list = $this->salles->getSalleList($this->organism);

        self::assertSame(['Bleue', 'Rouge'], array_column($list, 'name'));
        self::assertSame([10, 4], array_map('intval', array_column($list, 'places')));
        self::assertSame('1 rue A', $list[1]['adress']);
    }

    public function testUpdateAndDeleteIgnoreRoomsOfOtherOrganisms(): void
    {
        $this->salles->createSalle($this->otherOrganism, ['name' => 'Verte', 'places' => '6']);
        $id = (int) $this->salles->getSalleList($this->otherOrganism)[0]['id'];

        $this->salles->updateSalle($this->organism, $id, ['name' => 'Volée', 'places' => '1']);
        $this->salles->deleteSalle($this->organism, $id);

        self::assertSame('Verte', $this->salles->getSalleByIdAndOrganism($this->otherOrganism, $id)['name']);
    }

    public function testUpdateAndDelete(): void
    {
        $this->salles->createSalle($this->organism, ['name' => 'Bleue', 'places' => '10']);
        $id = (int) $this->salles->getSalleList($this->organism)[0]['id'];

        $this->salles->updateSalle($this->organism, $id, ['name' => 'Bleue 2', 'places' => '12', 'image' => 'salle.jpg']);
        $salle = $this->salles->getSalleByIdAndOrganism($this->organism, $id);
        self::assertSame(['Bleue 2', 12, 'salle.jpg'], [$salle['name'], (int) $salle['places'], $salle['image']]);

        $this->salles->deleteSalle($this->organism, $id);
        self::assertNull($this->salles->getSalleByIdAndOrganism($this->organism, $id));
    }
}
