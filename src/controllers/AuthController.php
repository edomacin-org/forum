<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\UserModel;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if ($this->currentUser() != null) {
             $this->redirect('/');
        }

        $this->render('auth/login', ['title' => 'Login', 'errorMsg' => null]);
    }

    public function login(): void
    {
        if ($this->currentUser() != null) {
             $this->redirect('/');
        }

        $username = $_POST["username"];
        $user = (new UserModel())->findByUsername($username);
        if ($user == null) {
            $this->render('auth/login', ['title' => 'Login', 'errorMsg' => 'Wrong credentials']);
            return;
        }

        $password = $_POST["password"];
        if (!password_verify($password, $user['password_hash'])) {
            $this->render('auth/login', ['title' => 'Login', 'errorMsg' => 'Wrong credentials']);
            return;
        }

        if ($user['is_banned'] == true) {
            $this->render('auth/login', ['title' => 'Login', 'errorMsg' => 'This account is blocked']);
            return;
        }

        $_SESSION['user'] = ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']];
        $this->redirect('/');
    }

    public function logout(): void
    {
        $_SESSION['user'] = null;
        $this->redirect('/');
    }
}
