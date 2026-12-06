<?php

class LogoutControler
{
    /* handles logouts */

    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function get(): void
    {
        /* logout and redirect to login page */
        $this->authService->logout();
        redirect('/login');
    }
}
