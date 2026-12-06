<?php

class SettingControler
{
    /* Handle requests that concern setting entities */

    private SettingService $settingService;
    private AuthService $authService;

    public function __construct()
    {
        $this->settingService = new SettingService();
        $this->authService = new AuthService();
    }

    public function get(int $organismId): void
    {
        /* display a list of settings */
        $userName = $this->authService->getUserName();
        $settingList = $this->settingService->getSettings($organismId);
        include 'Views/SettingListView.php';
    }

    public function post(int $organismId): void
    {
        /* create a setting and redirect */
        $this->settingService->createSetting($organismId, (string) ($_POST['setting'] ?? ''), (string) ($_POST['value'] ?? ''));
        redirect("/{$organismId}/settings");
    }

    public function put(int $organismId, int $settingId): void
    {
        /* update a setting and redirect */
        $this->settingService->updateSetting(
            $organismId,
            $settingId,
            (string) ($_POST['setting'] ?? ''),
            (string) ($_POST['value'] ?? ''),
        );
        redirect("/{$organismId}/settings");
    }

    public function delete(int $organismId, int $settingId): void
    {
        /* delete a setting and redirect */
        $this->settingService->deleteSetting($organismId, $settingId);
        redirect("/{$organismId}/settings");
    }
}
