<?php

class LoginGuardControler
{
    /* prevents access to pages if the user is not logged in */

    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function preventAccessIfNotLoggedIn(): void
    {
        /* if the user is not logged in, show the 403 page */
        if (!$this->authService->isLogged()) {
            http_response_code(403);
            include 'Views/403NotLoggedInView.php';
            exit();
        }
    }
}
