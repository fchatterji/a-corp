<?php

class ReservationControler
{
    /* handle requests that concern reservations */

    private ReservationService $reservationService;
    private SalleService $salleService;
    private PossibleHoursService $possibleHoursService;
    private AuthService $authService;
    private SettingService $settingService;

    public function __construct()
    {
        $this->reservationService = new ReservationService();
        $this->salleService = new SalleService();
        $this->possibleHoursService = new PossibleHoursService();
        $this->authService = new AuthService();
        $this->settingService = new SettingService();
    }

    public function getReservationList(int $organismId, string $day): void
    {
        /* displays a table of reservations for one day */
        $possibleHoursList = $this->possibleHoursService->getPossibleHours();
        $salleList = $this->salleService->getSalleList($organismId);
        $userId = $this->authService->getUserId();
        $userName = $this->authService->getUserName();
        $reservations = $this->reservationService->getReservationsByDayAndOrganism($organismId, $day);
        $settings = $this->settingService->getSettings($organismId);

        $date = new DateTimeImmutable($day);
        $previousDay = $date->modify('-1 day')->format('Y-m-d');
        $nextDay = $date->modify('+1 day')->format('Y-m-d');

        include 'Views/ReservationListView.php';
    }

    public function post(int $organismId): void
    {
        /* create a reservation and redirect */
        $result = $this->reservationService->createReservation($organismId, $this->authService->getUserId(), $_POST);
        $this->redirectToDay($organismId, $result);
    }

    public function put(int $organismId, int $reservationId): void
    {
        /* update a reservation and redirect */
        $result = $this->reservationService->updateReservation(
            $organismId,
            $this->authService->getUserId(),
            $reservationId,
            $_POST,
        );
        $this->redirectToDay($organismId, $result);
    }

    public function delete(int $organismId, int $reservationId): void
    {
        /* delete a reservation and redirect */
        $deleted = $this->reservationService->deleteReservation($organismId, $this->authService->getUserId(), $reservationId);
        $this->redirectToDay($organismId, [
            'error' => !$deleted,
            'message' => "La réservation n'a pas pu être supprimée.",
        ]);
    }

    /**
     * @param array{error: bool, message: string} $result
     */
    private function redirectToDay(int $organismId, array $result): never
    {
        if ($result['error']) {
            $_SESSION['reservationErrorMessage'] = $result['message'];
        }

        $day = isValidDay($_POST['day'] ?? null) ? $_POST['day'] : date('Y-m-d');
        redirect("/{$organismId}/reservations/{$day}");
    }
}
