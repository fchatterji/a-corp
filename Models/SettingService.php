<?php

class SettingService
{
    /* Settings service: key/value settings of an organism */

    private PDO $connection;

    public function __construct(?PDO $connection = null)
    {
        $this->connection = $connection ?? Connexion::init();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getSettings(int $organismId): array
    {
        $stmt = $this->connection->prepare('
            SELECT id, setting, value, organismId
            FROM setting
            WHERE organismId = :organismId
            ORDER BY id
        ');
        $stmt->execute([':organismId' => $organismId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createSetting(int $organismId, string $setting, string $value): void
    {
        $stmt = $this->connection->prepare('
            INSERT INTO setting (setting, value, organismId)
            VALUES (:setting, :value, :organismId)
        ');
        $stmt->execute([':setting' => $setting, ':value' => $value, ':organismId' => $organismId]);
    }

    public function updateSetting(int $organismId, int $settingId, string $setting, string $value): void
    {
        $stmt = $this->connection->prepare('
            UPDATE setting
            SET setting = :setting, value = :value
            WHERE id = :settingId AND organismId = :organismId
        ');
        $stmt->execute([
            ':settingId' => $settingId,
            ':organismId' => $organismId,
            ':setting' => $setting,
            ':value' => $value,
        ]);
    }

    public function deleteSetting(int $organismId, int $settingId): void
    {
        $stmt = $this->connection->prepare('DELETE FROM setting WHERE id = :settingId AND organismId = :organismId');
        $stmt->execute([':settingId' => $settingId, ':organismId' => $organismId]);
    }
}
