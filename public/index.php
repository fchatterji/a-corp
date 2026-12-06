<?php

// serve static assets directly when running under `php -S`
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

// application code lives one level above the web root
chdir(dirname(__DIR__));

require 'vendor/autoload.php';

Dotenv\Dotenv::createImmutable(getcwd())->safeLoad();
ini_set('display_errors', env('APP_DEBUG') === '1' ? '1' : '0');

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

/**
 * Stop with the 403 page unless the user is logged in.
 */
function requireLogin(): void
{
    (new LoginGuardControler())->preventAccessIfNotLoggedIn();
}

/**
 * Stop with a 403 page unless the user is logged in and a member of the organism.
 */
function requireMember(string $organismId, ?string $role = null): int
{
    requireLogin();
    (new OrganismGuardControler())->preventAccessIfNotMember((int) $organismId, $role);

    return (int) $organismId;
}

$router = new Bramus\Router\Router();

// LOGIN PROCESS
$router->get('/', function () {
    requireLogin();
    (new LoginControler())->home();
});

$router->get('/login', function () {
    (new LoginControler())->get();
});

$router->post('/login', function () {
    (new LoginControler())->post();
});

$router->post('/register', function () {
    (new RegisterControler())->post();
});

$router->get('/logout', function () {
    requireLogin();
    (new LogoutControler())->get();
});

// SALLES
$router->get('/(\d+)/salles', function (string $organismId) {
    (new SalleControler())->getSalleList(requireMember($organismId));
});

$router->post('/(\d+)/salle/create', function (string $organismId) {
    (new SalleControler())->post(requireMember($organismId));
});

$router->post('/(\d+)/salle/update/(\d+)', function (string $organismId, string $salleId) {
    (new SalleControler())->put(requireMember($organismId), (int) $salleId);
});

$router->post('/(\d+)/salle/delete/(\d+)', function (string $organismId, string $salleId) {
    (new SalleControler())->delete(requireMember($organismId), (int) $salleId);
});

// RESERVATIONS
$router->get('/(\d+)/reservations/([a-z0-9_-]+)', function (string $organismId, string $day) {
    $organismId = requireMember($organismId);

    if (!isValidDay($day)) {
        http_response_code(404);
        include 'Views/404ErrorView.php';
        return;
    }

    (new ReservationControler())->getReservationList($organismId, $day);
});

$router->post('/(\d+)/reservation/create', function (string $organismId) {
    (new ReservationControler())->post(requireMember($organismId));
});

$router->post('/(\d+)/reservation/update/(\d+)', function (string $organismId, string $reservationId) {
    (new ReservationControler())->put(requireMember($organismId), (int) $reservationId);
});

$router->post('/(\d+)/reservation/delete/(\d+)', function (string $organismId, string $reservationId) {
    (new ReservationControler())->delete(requireMember($organismId), (int) $reservationId);
});

// SETTINGS
$router->get('/(\d+)/settings', function (string $organismId) {
    (new SettingControler())->get(requireMember($organismId));
});

$router->post('/(\d+)/setting/create', function (string $organismId) {
    (new SettingControler())->post(requireMember($organismId));
});

$router->post('/(\d+)/setting/update/(\d+)', function (string $organismId, string $settingId) {
    (new SettingControler())->put(requireMember($organismId), (int) $settingId);
});

$router->post('/(\d+)/setting/delete/(\d+)', function (string $organismId, string $settingId) {
    (new SettingControler())->delete(requireMember($organismId), (int) $settingId);
});

// ORGANISMS
$router->get('/(\d+)/organisms', function (string $organismId) {
    requireLogin();
    (new OrganismControler())->get((int) $organismId);
});

$router->post('/(\d+)/organism/create', function () {
    requireLogin();
    (new OrganismControler())->post();
});

$router->post('/(\d+)/organism/update', function (string $organismId) {
    (new OrganismControler())->put(requireMember($organismId, 'creator'));
});

$router->post('/(\d+)/organism/delete', function (string $organismId) {
    (new OrganismControler())->delete(requireMember($organismId, 'creator'));
});

// MEMBERSHIPS
$router->get('/(\d+)/organisms/droits', function (string $organismId) {
    (new MembershipControler())->getMembershipList(requireMember($organismId));
});

// 404
$router->set404(function () {
    http_response_code(404);
    include 'Views/404ErrorView.php';
});

try {
    $router->run();
} catch (Throwable $exception) {
    error_log((string) $exception);
    http_response_code(500);
    echo 'Une erreur interne est survenue.';
}
