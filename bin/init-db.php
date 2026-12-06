<?php

/*
 * Create the database tables and the bookable time slots.
 *
 * Usage: php bin/init-db.php [--demo]
 *   --demo  also create a demo account, a group and three rooms
 *
 * The database is read from DB_DSN (see .env.example); by default a SQLite
 * file in var/.
 */

chdir(dirname(__DIR__));
require 'vendor/autoload.php';

Dotenv\Dotenv::createImmutable(getcwd())->safeLoad();

const DEMO_EMAIL = 'demo@example.com';
const DEMO_PASSWORD = 'demo-password';

$connection = Connexion::init();
Schema::create($connection);
Schema::seedPossibleHours($connection);
echo "Schema ready.\n";

if (!in_array('--demo', $argv, true)) {
    exit(0);
}

$auth = new AuthService($connection);
$result = $auth->register(DEMO_EMAIL, DEMO_PASSWORD, DEMO_PASSWORD);
if ($result['error']) {
    fwrite(STDERR, "Demo account not created: {$result['message']}\n");
    exit(1);
}

$stmt = $connection->prepare('SELECT id FROM users WHERE email = :email');
$stmt->execute([':email' => DEMO_EMAIL]);
$userId = (int) $stmt->fetchColumn();
$connection->prepare('UPDATE users SET username = :username WHERE id = :id')
    ->execute([':username' => 'demo', ':id' => $userId]);

$organismId = (new OrganismService($connection))->createOrganism(['name' => 'A-corp', 'logo' => '']);
(new MembershipService($connection))->createMembership($userId, $organismId, 'creator');

$settings = new SettingService($connection);
$settings->createSetting($organismId, 'startDay', 'monday');
$settings->createSetting($organismId, 'endDay', 'friday');

$salles = new SalleService($connection);
foreach ([['Salle Bleue', 8], ['Salle Rouge', 12], ['Auditorium', 40]] as [$name, $places]) {
    $salles->createSalle($organismId, ['name' => $name, 'places' => $places, 'adress' => '', 'image' => '']);
}

echo 'Demo account: ' . DEMO_EMAIL . ' / ' . DEMO_PASSWORD . "\n";
