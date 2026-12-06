<?php

namespace Tests;

use SettingService;

final class SettingServiceTest extends DatabaseTestCase
{
    public function testSettingsAreScopedToTheirOrganism(): void
    {
        $settings = new SettingService($this->db);
        $mine = $this->createOrganismFor($this->createUser('alice@example.com'), 'A-corp');
        $other = $this->createOrganismFor($this->createUser('bob@example.com'), 'B-corp');
        $settings->createSetting($mine, 'startDay', 'monday');
        $settings->createSetting($other, 'startDay', 'sunday');
        $otherId = (int) $settings->getSettings($other)[0]['id'];

        $settings->updateSetting($mine, $otherId, 'startDay', 'tuesday');
        $settings->deleteSetting($mine, $otherId);

        self::assertSame('sunday', $settings->getSettings($other)[0]['value']);
        self::assertSame('monday', $settings->getSettings($mine)[0]['value']);
    }

    public function testUpdateAndDelete(): void
    {
        $settings = new SettingService($this->db);
        $organism = $this->createOrganismFor($this->createUser('alice@example.com'), 'A-corp');
        $settings->createSetting($organism, 'endDay', 'friday');
        $id = (int) $settings->getSettings($organism)[0]['id'];

        $settings->updateSetting($organism, $id, 'endDay', 'saturday');
        self::assertSame('saturday', $settings->getSettings($organism)[0]['value']);

        $settings->deleteSetting($organism, $id);
        self::assertSame([], $settings->getSettings($organism));
    }
}
