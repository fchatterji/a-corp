<?php

class OrganismGuardControler
{
    /* prevents access to an organism's pages if the user is not a member */

    private AuthService $authService;
    private MembershipService $membershipService;

    public function __construct()
    {
        $this->authService = new AuthService();
        $this->membershipService = new MembershipService();
    }

    /**
     * Show the 403 page unless the logged-in user belongs to the organism
     * (and has $requiredRole, when given).
     */
    public function preventAccessIfNotMember(int $organismId, ?string $requiredRole = null): void
    {
        $role = $this->membershipService->getRole($this->authService->getUserId(), $organismId);

        if ($role === null || ($requiredRole !== null && $role !== $requiredRole)) {
            http_response_code(403);
            $userName = $this->authService->getUserName();
            include 'Views/403NotMemberView.php';
            exit();
        }
    }
}
