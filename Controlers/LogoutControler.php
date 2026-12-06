<?php

class LogoutControler
{
    /* handles logouts */
    public $service;

    public function __construct()
    {
        $this->service = new AuthService();
    }

    public function get()
    {
        /* logout and redirect to login page */
        $boolean = $this->service->logout($_COOKIE["authID"]);
        header("Location: /login");
        exit();
    }
}
