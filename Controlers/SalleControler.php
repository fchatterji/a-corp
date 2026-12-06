<?php

class SalleControler
{
    /* Handle requests that concern salle entities */

    private SalleService $salleService;
    private AuthService $authService;

    public function __construct()
    {
        $this->salleService = new SalleService();
        $this->authService = new AuthService();
    }

    public function getSalleList(int $organismId): void
    {
        /* display a list of salles */
        $salleList = $this->salleService->getSalleList($organismId);
        $userName = $this->authService->getUserName();
        include 'Views/SalleListView.php';
    }

    public function post(int $organismId): void
    {
        /* create a salle and redirect */
        $this->salleService->createSalle($organismId, $_POST);
        redirect("/{$organismId}/salles");
    }

    public function put(int $organismId, int $salleId): void
    {
        /* update a salle and redirect */
        $this->salleService->updateSalle($organismId, $salleId, $_POST);
        redirect("/{$organismId}/salles");
    }

    public function delete(int $organismId, int $salleId): void
    {
        /* delete a salle (and its reservations) and redirect */
        $this->salleService->deleteSalle($organismId, $salleId);
        redirect("/{$organismId}/salles");
    }
}
