<?php

class MembershipControler
{
    /* Handle requests that concern memberships */

    private MembershipService $membershipService;
    private AuthService $authService;

    public function __construct()
    {
        $this->membershipService = new MembershipService();
        $this->authService = new AuthService();
    }

    public function getMembershipList(int $organismId): void
    {
        $userName = $this->authService->getUserName();
        $membershipList = $this->membershipService->getMembershipListByOrganism($organismId);
        include 'Views/MembershipView.php';
    }
}
