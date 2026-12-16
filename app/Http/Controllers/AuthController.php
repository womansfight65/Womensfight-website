<?php

namespace CrmSaas\Http\Controllers;

use SaasCore\Auth\Auth;
use SaasCore\Support\Html;

class AuthController
{
    public function __construct(private Auth $auth)
    {
    }

    public function showLogin(): void
    {
        $auth = $this->auth;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        require __DIR__ . '/../../Views/login.php';
    }

    public function login(): void
    {
        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $_SESSION['flash_error'] = 'Invalid session, please try again.';
            $this->redirect('/crm-saas/login');
        }

        $email = trim($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        [$ok, $result] = $this->auth->attemptLogin($email, $password);
        if (!$ok) {
            $_SESSION['flash_error'] = $result;
            $this->redirect('/crm-saas/login');
        }

        $this->redirect('/crm-saas/dashboard');
    }

    public function showRegister(): void
    {
        $auth = $this->auth;
        $error = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        require __DIR__ . '/../../Views/register.php';
    }

    public function register(): void
    {
        if (!$this->auth->checkCsrf($_POST['csrf_token'] ?? '')) {
            $_SESSION['flash_error'] = 'Invalid session, please try again.';
            $this->redirect('/crm-saas/register');
        }

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        [$ok, $result] = $this->auth->register($name, $email, $password);
        if (!$ok) {
            $_SESSION['flash_error'] = $result;
            $this->redirect('/crm-saas/register');
        }

        $this->redirect('/crm-saas/onboarding');
    }

    public function logout(): void
    {
        $this->auth->logOut();
        $this->redirect('/crm-saas/login');
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}
