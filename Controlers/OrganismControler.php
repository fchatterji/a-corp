<?php

class OrganismControler
{
    /* Handle requests that concern organism entities */

    private OrganismService $organismService;
    private AuthService $authService;
    private MembershipService $membershipService;
    private SettingService $settingService;

    public function __construct()
    {
        $this->organismService = new OrganismService();
        $this->authService = new AuthService();
        $this->membershipService = new MembershipService();
        $this->settingService = new SettingService();
    }

    public function get(int $organismId): void
    {
        /* list the organisms of the current user */
        $userName = $this->authService->getUserName();
        $organismList = $this->organismService->getOrganismListByUser($this->authService->getUserId());
        $day = date('Y-m-d');
        include 'Views/OrganismListView.php';
    }

    public function post(): void
    {
        /* create an organism with the current user as creator, and default settings */
        $organismId = $this->organismService->createOrganism($_POST);
        $this->membershipService->createMembership($this->authService->getUserId(), $organismId, 'creator');
        $this->settingService->createSetting($organismId, 'startDay', 'monday');
        $this->settingService->createSetting($organismId, 'endDay', 'friday');
        redirect("/{$organismId}/organisms");
    }

    public function put(int $organismId): void
    {
        /* update an organism and redirect */
        $this->organismService->updateOrganism($organismId, $_POST);
        redirect("/{$organismId}/organisms");
    }

    public function delete(int $organismId): void
    {
        /* delete an organism (and its rooms, reservations and settings) and redirect */
        $this->organismService->deleteOrganism($organismId);
        redirect('/');
    }
}
