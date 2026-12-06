<?php

use PHPAuth\Auth;
use PHPAuth\Config;

class AuthService
{
    /* Authentication service

    A thin wrapper around PHPAuth, to keep a consistent interface and make
    it easier to change the auth system later.
    */

    private PDO $connection;
    private Auth $auth;

    /**
     * @param array<string, mixed> $overrides PHPAuth settings to change (used by tests)
     */
    public function __construct(?PDO $connection = null, array $overrides = [])
    {
        $this->connection = $connection ?? Connexion::init();
        $config = new Config(
            $this->connection,
            array_merge(self::defaultConfig(), $overrides),
            Config::CONFIG_TYPE_ARRAY,
            'fr_FR',
        );
        $this->auth = new Auth($this->connection, $config);
    }

    /**
     * PHPAuth settings. Secrets and deployment-specific values come from the environment.
     *
     * @return array<string, mixed>
     */
    public static function defaultConfig(): array
    {
        return [
            'site_name' => 'A-corp',
            'site_url' => env('APP_URL', 'http://localhost:8000'),
            'site_email' => env('MAIL_FROM', 'no-reply@example.com'),
            'site_key' => env('AUTH_SITE_KEY', 'change-me-in-dot-env'),
            'site_timezone' => env('APP_TIMEZONE', 'Europe/Paris'),
            'site_language' => 'fr_FR',
            'site_activation_page' => 'activate',
            'site_password_reset_page' => 'reset',
            'translation_source' => 'php',
            'bcrypt_cost' => 10,
            'attack_mitigation_time' => '+30 minutes',
            'attempts_before_verify' => 5,
            'attempts_before_ban' => 30,
            'cookie_name' => 'authID',
            'cookie_path' => '/',
            'cookie_domain' => null,
            'cookie_secure' => env('COOKIE_SECURE', '0') === '1',
            'cookie_http' => true,
            'cookie_samesite' => 'Lax',
            'cookie_forget' => '+120 minutes',
            'cookie_remember' => '+1 month',
            'cookie_renew' => '+5 minutes',
            'allow_concurrent_sessions' => false,
            'uses_session' => false,
            'emailmessage_suppress_activation' => 1,
            'emailmessage_suppress_reset' => 1,
            'request_key_expiration' => '+10 minutes',
            'verify_email_min_length' => 5,
            'verify_email_max_length' => 100,
            'verify_password_min_length' => 8,
            'smtp' => 0,
            'table_attempts' => 'attempts',
            'table_requests' => 'requests',
            'table_sessions' => 'sessions',
            'table_users' => 'users',
            'table_emails_banned' => 'emails_banned',
            'table_translations' => '',
        ];
    }

    public function isLogged(): bool
    {
        return $this->auth->isLogged();
    }

    /**
     * Authenticate a user. PHPAuth sets the session cookie itself.
     *
     * @return array{error: bool, message: string}
     */
    public function login(string $email, string $password, bool $remember): array
    {
        $result = $this->auth->login($email, $password, $remember ? 1 : 0);

        return ['error' => (bool) $result['error'], 'message' => self::plainText($result['message'])];
    }

    /**
     * Terminate the current session.
     */
    public function logout(): bool
    {
        return $this->auth->logout($this->auth->getCurrentSessionHash());
    }

    /**
     * Register a new, already active, user account.
     *
     * @return array{error: bool, message: string}
     */
    public function register(string $email, string $password, string $repeatPassword): array
    {
        $result = $this->auth->register($email, $password, $repeatPassword);

        return ['error' => (bool) $result['error'], 'message' => self::plainText($result['message'])];
    }

    /**
     * Id of the logged-in user, or 0 when nobody is logged in.
     */
    public function getUserId(): int
    {
        return $this->isLogged() ? $this->auth->getCurrentUID() : 0;
    }

    /**
     * Display name of the logged-in user (username, or e-mail when unset).
     *
     * @return array{username: string}
     */
    public function getUserName(): array
    {
        $stmt = $this->connection->prepare('SELECT COALESCE(username, email) AS username FROM users WHERE id = :id');
        $stmt->execute([':id' => $this->getUserId()]);
        $username = $stmt->fetchColumn();

        return ['username' => $username === false ? '' : (string) $username];
    }

    /**
     * PHPAuth messages contain HTML entities; turn them into plain text
     * so that they can be escaped once when displayed.
     */
    private static function plainText(string $message): string
    {
        return html_entity_decode($message, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
