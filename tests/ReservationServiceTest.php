<?php

namespace Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use ReservationService;
use SalleService;

final class ReservationServiceTest extends DatabaseTestCase
{
    private const DAY = '2026-12-07';

    private ReservationService $reservations;
    private int $alice;
    private int $bob;
    private int $organism;
    private int $otherOrganism;
    private int $salle;
    private int $otherSalle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reservations = new ReservationService($this->db);

        $this->alice = $this->createUser('alice@example.com');
        $this->bob = $this->createUser('bob@example.com');
        $this->organism = $this->createOrganismFor($this->alice, 'A-corp');
        $this->otherOrganism = $this->createOrganismFor($this->bob, 'B-corp');

        $salles = new SalleService($this->db);
        $salles->createSalle($this->organism, ['name' => 'Bleue', 'places' => 10]);
        $salles->createSalle($this->organism, ['name' => 'Rouge', 'places' => 4]);
        $salles->createSalle($this->otherOrganism, ['name' => 'Verte', 'places' => 6]);
        [$this->salle] = array_column($salles->getSalleList($this->organism), 'id');
        [$this->otherSalle] = array_column($salles->getSalleList($this->otherOrganism), 'id');
    }

    /**
     * @param array<string, string> $overrides
     * @return array<string, mixed>
     */
    private function input(int $start, int $end, array $overrides = []): array
    {
        return $overrides + [
            'salleId' => (string) $this->salle,
            'day' => self::DAY,
            'startHourId' => (string) $start,
            'endHourId' => (string) $end,
            'numGuests' => '3',
            'title' => 'Réunion',
        ];
    }

    public function testCreateReservation(): void
    {
        $result = $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6));

        self::assertFalse($result['error'], $result['message']);
        $list = $this->reservations->getReservationsByDayAndOrganism($this->organism, self::DAY);
        self::assertCount(1, $list);
        self::assertSame('Réunion', $list[0]['title']);
        self::assertSame('Bleue', $list[0]['name']);
        self::assertSame($this->alice, (int) $list[0]['userId']);
        self::assertSame('09:00:00', $list[0]['hour']);
    }

    public function testUserIdIsNotTakenFromInput(): void
    {
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6, ['userId' => (string) $this->bob]));

        $list = $this->reservations->getReservationsByDayAndOrganism($this->organism, self::DAY);
        self::assertSame($this->alice, (int) $list[0]['userId']);
    }

    /**
     * @return iterable<string, array{int, int, bool}>
     */
    public static function slots(): iterable
    {
        // the existing reservation runs from slot 3 to slot 6
        yield 'same slot' => [3, 6, true];
        yield 'inside' => [4, 5, true];
        yield 'containing' => [2, 7, true];
        yield 'overlapping start' => [1, 4, true];
        yield 'overlapping end' => [5, 8, true];
        yield 'just before' => [1, 3, false];
        yield 'just after' => [6, 8, false];
    }

    #[DataProvider('slots')]
    public function testConflictDetection(int $start, int $end, bool $conflict): void
    {
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6));

        $result = $this->reservations->createReservation($this->organism, $this->bob, $this->input($start, $end));

        self::assertSame($conflict, $result['error'], $result['message']);
    }

    public function testSameSlotInAnotherRoomIsAllowed(): void
    {
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6));
        $rouge = (int) array_column((new SalleService($this->db))->getSalleList($this->organism), 'id')[1];

        $result = $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6, ['salleId' => (string) $rouge]));

        self::assertFalse($result['error'], $result['message']);
    }

    /**
     * @return iterable<string, array{int, int, array<string, string>}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'end before start' => [6, 3, []];
        yield 'zero length' => [4, 4, []];
        yield 'unknown hour' => [3, 99, []];
        yield 'bad day' => [3, 6, ['day' => '2026-02-30']];
        yield 'no guests' => [3, 6, ['numGuests' => '0']];
        yield 'missing room' => [3, 6, ['salleId' => '999']];
    }

    /**
     * @param array<string, string> $overrides
     */
    #[DataProvider('invalidInputs')]
    public function testInvalidInputIsRejected(int $start, int $end, array $overrides): void
    {
        $result = $this->reservations->createReservation($this->organism, $this->alice, $this->input($start, $end, $overrides));

        self::assertTrue($result['error']);
        self::assertSame(0, $this->countRows('reservation'));
    }

    public function testRoomOfAnotherOrganismIsRejected(): void
    {
        $result = $this->reservations->createReservation(
            $this->organism,
            $this->alice,
            $this->input(3, 6, ['salleId' => (string) $this->otherSalle]),
        );

        self::assertTrue($result['error']);
    }

    public function testListOnlyShowsTheOrganismAndDay(): void
    {
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6));
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6, ['day' => '2026-12-08']));
        $this->reservations->createReservation(
            $this->otherOrganism,
            $this->bob,
            $this->input(3, 6, ['salleId' => (string) $this->otherSalle]),
        );

        self::assertCount(1, $this->reservations->getReservationsByDayAndOrganism($this->organism, self::DAY));
        self::assertCount(1, $this->reservations->getReservationsByDayAndOrganism($this->otherOrganism, self::DAY));
    }

    public function testOwnerCanMoveTheirReservationWithinItsOwnSlot(): void
    {
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6));
        $id = $this->onlyReservationId();

        $result = $this->reservations->updateReservation($this->organism, $this->alice, $id, $this->input(4, 7, ['title' => 'Point']));

        self::assertFalse($result['error'], $result['message']);
        $row = $this->reservations->getReservationsByDayAndOrganism($this->organism, self::DAY)[0];
        self::assertSame(['Point', 4, 7], [$row['title'], (int) $row['startHourId'], (int) $row['endHourId']]);
    }

    public function testUpdateCannotOverlapAnotherReservation(): void
    {
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(1, 3));
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6));
        $id = max(array_column($this->reservations->getReservationsByDayAndOrganism($this->organism, self::DAY), 'id'));

        $result = $this->reservations->updateReservation($this->organism, $this->alice, (int) $id, $this->input(2, 6));

        self::assertTrue($result['error']);
    }

    public function testOtherUsersCannotUpdateOrDelete(): void
    {
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6));
        $id = $this->onlyReservationId();

        $update = $this->reservations->updateReservation($this->organism, $this->bob, $id, $this->input(4, 7, ['title' => 'Pris']));
        $deleted = $this->reservations->deleteReservation($this->organism, $this->bob, $id);

        self::assertTrue($update['error']);
        self::assertFalse($deleted);
        self::assertSame('Réunion', $this->reservations->getReservationsByDayAndOrganism($this->organism, self::DAY)[0]['title']);
    }

    public function testOwnerCanDelete(): void
    {
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6));

        self::assertTrue($this->reservations->deleteReservation($this->organism, $this->alice, $this->onlyReservationId()));
        self::assertSame(0, $this->countRows('reservation'));
    }

    public function testDeletingARoomDeletesItsReservations(): void
    {
        $this->reservations->createReservation($this->organism, $this->alice, $this->input(3, 6));

        (new SalleService($this->db))->deleteSalle($this->organism, $this->salle);

        self::assertSame(0, $this->countRows('reservation'));
    }

    private function onlyReservationId(): int
    {
        $list = $this->reservations->getReservationsByDayAndOrganism($this->organism, self::DAY);
        self::assertCount(1, $list);

        return (int) $list[0]['id'];
    }
}
