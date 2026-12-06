<?php

class RegisterControler
{
    /* handles registering */

    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function post(): void
    {
        /* register a user and redirect to login page */
        $result = $this->authService->register(
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['password'] ?? ''),
            (string) ($_POST['repeatPassword'] ?? ''),
        );

        $key = $result['error'] ? 'registerErrorMessage' : 'registerSuccessMessage';
        $_SESSION[$key] = $result['message'];
        redirect('/login');
    }
}
