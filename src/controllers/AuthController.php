<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\UserModel;
use DateTimeImmutable;

final class AuthController extends Controller
{
    public function showAccount(): void
    {
        $user = $this->currentUser();
        if ($user == null) {
            $this->redirect('/login');
        }

        $fullUser = (new UserModel())->findByUsername($user['username']);
        $this->render('auth/account', [
            'title' => 'Account',
            'user' => $fullUser,
            'joined_at' => (new DateTimeImmutable($fullUser['created_at']))->format('l jS \o\f F Y h:i:s A'),
        ]);
    }

    public function showLogin(): void
    {
        if ($this->currentUser() != null) {
             $this->redirect('/');
        }

        $this->render('auth/login', ['title' => 'Login', 'errorMsg' => null]);
    }

    public function showRegister(): void
    {
        if ($this->currentUser() != null) {
             $this->redirect('/');
        }

        $this->render('auth/register', ['title' => 'Register', 'usernameErrorMsg' => null, 'emailErrorMsg' => null, 'passwordErrorMsg' => null]);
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

    public function register(): void
    {
        if ($this->currentUser() != null) {
             $this->redirect('/');
        }

        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = $_POST['password'];

        if ((new UserModel())->findByUsername($username) != null) {
            $this->showRegisterWithErrors('Username already taken', null, null);
            return;
        }

        if ((new UserModel())->findByEmail($email) != null) {
            $this->showRegisterWithErrors(null, 'Email already in use', null);
            return;
        }

        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            $this->showRegisterWithErrors('Username must be between 3 and 20 characters (digits, letters and underscores)', null, null);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->showRegisterWithErrors(null, 'Email is not valid', null);
            return;
        }

        if (strlen($password) < 8) {
            $this->showRegisterWithErrors(null, null, "Password must be at least 8 chars long");
            return;
        }

        $userId = (new UserModel())->create($username, $email, password_hash($password, PASSWORD_DEFAULT));
        if ($userId == null) {
            $this->showRegisterWithErrors(null, null, "Something went wrong");
            return;
        }
        $_SESSION['user'] = ['id' => $userId, 'username' => $username, 'role' => 'user'];
        $this->redirect('/');
    }

    public function logout(): void
    {
        $_SESSION['user'] = null;
        $this->redirect('/');
    }

    private function showRegisterWithErrors(?string $usrError, ?string $emailErr, ?string $passErr): void
    {
        $this->render(
            'auth/register',
            [
                'title' => 'Register',
                'usernameErrorMsg' => $usrError,
                'emailErrorMsg' => $emailErr,
                'passwordErrorMsg' => $passErr,
            ]
        );
    }
}
