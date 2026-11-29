<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\LoginAttemptModel;
use App\Models\UserModel;

/**
 * Registration, login, logout, and the account page (UC-03, UC-04).
 *
 * The session stores only the user's id, username, and role. src/bootstrap.php
 * refreshes them from the database on every request.
 */
final class AuthController extends Controller
{
    /** Same text for an unknown user and a wrong password, so usernames cannot be guessed (UC-04, alt. A). */
    private const INVALID_LOGIN = 'Invalid username or password.';

    /** Shown when the CSRF token is missing or old, for example after the session expired. */
    private const EXPIRED_FORM = 'The form has expired. Please try again.';

    /** Shows the logged-in user's account details. Guests are sent to /login. */
    public function showAccount(): void
    {
        $user = $this->requireRole();

        $fullUser = (new UserModel())->findById($user['id']);
        $this->render('auth/account', [
            'title' => 'Account',
            'user' => $fullUser,
            'joined_at' => format_date($fullUser['created_at']),
        ]);
    }

    /**
     * Shows the login form. A logged-in user is sent to the home page.
     * ?next=... is the page to return to after login.
     */
    public function showLogin(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/');
        }

        $this->renderLogin(null, '', safe_next($_GET['next'] ?? null));
    }

    /** Shows the registration form. A logged-in user is sent to the home page. */
    public function showRegister(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/');
        }

        $this->renderRegister([], '', '');
    }

    /**
     * Logs a user in with username or email and password (UC-04, FR-AUTH-04).
     *
     * Order of checks:
     *   1. CSRF token (FR-AUTH-09).
     *   2. The account exists. If not, a password hash is still computed, so
     *      the answer takes as long as for a real account (no timing hint).
     *   3. The account is not blocked by too many failed attempts (FR-AUTH-05).
     *   4. The password is correct. A wrong one is counted as a failed attempt.
     *   5. The account is not banned (FR-AUTH-07).
     * Then the session id is renewed and the user goes back to ?next.
     */
    public function login(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/');
        }

        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $next = safe_next($_POST['next'] ?? null);

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->renderLogin(self::EXPIRED_FORM, $login, $next, 403);
            return;
        }

        $user = $login === '' ? null : (new UserModel())->findByLogin($login);

        if ($user === null) {
            // Spend the same time as password_verify() would, then answer like a wrong password.
            password_hash($password, PASSWORD_DEFAULT);
            $this->renderLogin(self::INVALID_LOGIN, $login, $next, 422);
            return;
        }

        $attempts = new LoginAttemptModel();
        $userId = (int) $user['id'];

        // A blocked account is refused even with the right password.
        $secondsLeft = $attempts->secondsBlocked($userId);
        if ($secondsLeft > 0) {
            $this->renderLogin($this->blockedMessage($secondsLeft), $login, $next, 429);
            return;
        }

        if (!password_verify($password, $user['password_hash'])) {
            $attempts->recordFailure($userId);

            // The fifth wrong password starts the block right away, so say so now.
            $secondsLeft = $attempts->secondsBlocked($userId);
            $message = $secondsLeft > 0 ? $this->blockedMessage($secondsLeft) : self::INVALID_LOGIN;

            $this->renderLogin($message, $login, $next, 422);
            return;
        }

        if ((bool) $user['is_banned']) {
            $this->renderLogin('This account is blocked.', $login, $next, 403);
            return;
        }

        $attempts->clear($userId);
        $this->startSession($userId, $user['username'], $user['role']);

        $this->redirect($next);
    }

    /**
     * Registers a new user with the role 'user' and logs them in (UC-03).
     *
     * Checks: username format (3 to 20 letters, digits, underscores), valid
     * email, password of at least 8 characters, then that the username and
     * email are free. All field errors are shown at once, and the entered
     * username and email stay in the form (UC-03, alternative flow).
     * The password is stored only as a hash (FR-AUTH-03).
     */
    public function register(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->renderRegister(['form' => self::EXPIRED_FORM], $username, $email, 403);
            return;
        }

        $errors = [];
        $userModel = new UserModel();

        // Format first, so a bad value is not sent to the database at all.
        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            $errors['username'] = 'Username must be 3 to 20 characters: letters, digits, and underscores.';
        } elseif ($userModel->findByUsername($username) !== null) {
            $errors['username'] = 'This username is already taken.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($userModel->findByEmail($email) !== null) {
            $errors['email'] = 'This email is already in use.';
        }

        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters long.';
        }

        if ($errors !== []) {
            $this->renderRegister($errors, $username, $email, 422);
            return;
        }

        $userId = $userModel->create($username, $email, password_hash($password, PASSWORD_DEFAULT));

        // null means another registration took the username or email a moment ago.
        if ($userId === null) {
            $this->renderRegister(['form' => 'This username or email was just taken. Please choose another.'], $username, $email, 422);
            return;
        }

        $this->startSession($userId, $username, 'user');

        $this->redirect('/');
    }

    /**
     * Logs the user out (FR-AUTH-06).
     *
     * It is a POST with a CSRF token, so another site cannot log the user out
     * with a link or an image. The session data, the session cookie, and the
     * session on the server are all removed.
     */
    public function logout(): void
    {
        if (!csrf_validate($_POST['csrf_token'] ?? null)) {
            $this->render('errors/403', ['title' => 'Forbidden'], 403);
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 3600,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'],
            ]);
        }

        session_destroy();

        $this->redirect('/');
    }

    /**
     * Logs the user in on this session.
     *
     * session_regenerate_id(true) gives the session a new id and deletes the
     * old one, so an id that an attacker planted before login is useless
     * afterwards (session fixation, FR-AUTH-08).
     */
    private function startSession(int $userId, string $username, string $role): void
    {
        session_regenerate_id(true);

        $_SESSION['user'] = ['id' => $userId, 'username' => $username, 'role' => $role];
    }

    /** Message for a blocked account, with the time left in minutes (UC-04, alt. B). */
    private function blockedMessage(int $secondsLeft): string
    {
        $minutes = (int) ceil($secondsLeft / 60);

        return sprintf(
            'Too many failed attempts. Try again in %d minute%s.',
            $minutes,
            $minutes === 1 ? '' : 's'
        );
    }

    /**
     * Renders the login form.
     *
     * @param string|null $error  message above the form, or null
     * @param string      $login  entered username or email, kept in the form
     * @param string      $next   safe page to return to after login
     */
    private function renderLogin(?string $error, string $login, string $next, int $status = 200): void
    {
        $this->render('auth/login', [
            'title'     => 'Login',
            'errorMsg'  => $error,
            'old_login' => $login,
            'next'      => $next,
        ], $status);
    }

    /**
     * Renders the registration form.
     *
     * @param array<string, string> $errors field => message; 'form' is a message for the whole form
     */
    private function renderRegister(array $errors, string $username, string $email, int $status = 200): void
    {
        $this->render('auth/register', [
            'title'        => 'Register',
            'errors'       => $errors,
            'old_username' => $username,
            'old_email'    => $email,
        ], $status);
    }
}
