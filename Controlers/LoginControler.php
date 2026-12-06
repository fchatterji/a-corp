<?php

class LoginControler
{
    /* handles logins */

    private AuthService $authService;
    private OrganismService $organismService;

    public function __construct()
    {
        $this->authService = new AuthService();
        $this->organismService = new OrganismService();
    }

    public function get(): void
    {
        /* display login page */
        $isLogged = $this->authService->isLogged();
        $userName = $this->authService->getUserName();
        $organismId = $this->organismService->findDefaultOrganismId($this->authService->getUserId());
        include 'Views/LoginView.php';
    }

    public function post(): void
    {
        /* login then redirect to the home page */
        $result = $this->authService->login(
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['password'] ?? ''),
            isset($_POST['remember']),
        );

        if ($result['error']) {
            $_SESSION['loginErrorMessage'] = $result['message'];
            redirect('/login');
        }

        $_SESSION['loginSuccessMessage'] = $result['message'];
        redirect('/');
    }

    public function home(): void
    {
        /* open today's reservations of the user's first organism, or the organism list */
        $organismId = $this->organismService->findDefaultOrganismId($this->authService->getUserId());

        if ($organismId === 0) {
            redirect('/0/organisms');
        }

        redirect("/{$organismId}/reservations/" . date('Y-m-d'));
    }
}
