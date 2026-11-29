<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\UserModel;

/**
 * Registration, login, logout, and the account page (UC-03, UC-04).
 *
 * The session stores only the user's id, username, and role. src/bootstrap.php
 * refreshes them from the database on every request.
 */
final class AuthController extends Controller
{
    /** Shows the logged-in user's account details. Guests are sent to /login. */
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
            'joined_at' => format_date($fullUser['created_at']),
        ]);
    }

    /** Shows the login form. A logged-in user is sent to the home page. */
    public function showLogin(): void
    {
        if ($this->currentUser() != null) {
             $this->redirect('/');
        }

        $this->render('auth/login', ['title' => 'Login', 'errorMsg' => null]);
    }

    /** Shows the registration form. A logged-in user is sent to the home page. */
    public function showRegister(): void
    {
        if ($this->currentUser() != null) {
             $this->redirect('/');
        }

        $this->render('auth/register', ['title' => 'Register', 'usernameErrorMsg' => null, 'emailErrorMsg' => null, 'passwordErrorMsg' => null]);
    }

    /**
     * Logs a user in with username and password (UC-04).
     *
     * A wrong username and a wrong password give the same message, so the form
     * does not reveal which usernames exist. Blocked users cannot log in.
     */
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

    /**
     * Registers a new user with the role 'user' and logs them in (UC-03).
     *
     * Checks: unique username and email, username format (3 to 20 letters,
     * digits, underscores), valid email, and a password of at least 8 characters.
     * The password is stored only as a hash (FR-AUTH-03).
     */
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

    /** Logs the user out and sends them to the home page. */
    public function logout(): void
    {
        $_SESSION['user'] = null;
        $this->redirect('/');
    }

    /** Renders the registration form with an error next to the field that failed. */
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
