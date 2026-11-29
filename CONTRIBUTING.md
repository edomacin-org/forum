# Contributing to Forum

Thank you for working on the Forum. This document explains how we work together: how to set up the project, how changes move from an issue to the main branch, and how to implement a use case from the SRS across the database, model, controller, router, and view.

The requirements are in [docs/SRS.md](docs/SRS.md). Read sections 2 (overall description), 3 (requirements), and 4 (use cases) before your first change. Every issue on GitHub links to a user story (US-xx) and a use case (UC-xx) from that document.

---

## Table of Contents

1. Project structure
2. Local setup
3. Workflow: issues, branches, forks, and pull requests
4. Commit messages
5. Coding rules
6. Implementing a use case, step by step
7. Database migrations and seed data
8. Testing before a pull request
9. Pull request checklist
10. Code review
11. Getting help

---

## 1. Project Structure

```
forum/
├── public/                 Web root. The only folder exposed by Apache.
│   ├── index.php           Front controller: loads bootstrap, registers routes, dispatches
│   ├── .htaccess           Sends every non-file request to index.php
│   ├── css/app.css         Styles
│   └── js/app.js           Frontend scripts (fetch calls, small UI helpers)
├── src/
│   ├── bootstrap.php       Autoloader, .env, helpers, session, CSRF token, session user refresh
│   ├── core/               Framework-like classes shared by the whole app
│   │   ├── Env.php         Reads configuration from environment variables
│   │   ├── Database.php    One shared PDO connection
│   │   ├── BaseModel.php   fetchAll, fetchOne, execute, transaction helpers
│   │   ├── Router.php      Maps URL patterns and HTTP methods to controller actions
│   │   ├── Controller.php  render, redirect, json, requireRole
│   │   └── helpers.php     e() for HTML escaping, csrf_validate(), format_date()
│   ├── controllers/        One class per feature area (BoardController, ThreadController, ...)
│   ├── models/             Database access, one class per table or concept (BoardModel, ThreadModel, ...)
│   ├── services/           ImageService: upload validation, re-encoding, storage
│   └── views/              HTML templates
│       ├── layout.php      Shared page frame
│       ├── admin/          Admin and statistics pages
│       ├── auth/           Login, registration, account
│       ├── boards/         Board pages
│       ├── moderation/     Moderation queue
│       ├── replies/        Reply edit form
│       ├── threads/        Thread pages
│       └── errors/         404.php, 403.php
├── db/
│   ├── migrations/         Schema changes, applied in order (001_..., 002_..., ...)
│   └── seeds/              Demo data for development only
├── bin/
│   ├── migrate.php         Applies pending migrations
│   └── seed.php            Creates demo users and runs db/seeds (development only)
├── docs/
│   └── SRS.md              Software Requirements Specification
├── uploads/                User images (created at runtime, not in Git)
├── Caddyfile               HTTPS reverse proxy config for polje.org
├── compose.yml             Development stack (PostgreSQL)
├── compose.prod.yml        Production stack (PostgreSQL, migrate, seed, PHP with Apache, Caddy)
├── Containerfile           Production image
├── .env.example            Template for local configuration
├── .gitignore
├── .dockerignore
├── CONTRIBUTING.md         This file
└── README.md
```

### Layer responsibilities

| Layer | Does | Does not |
|---|---|---|
| Controller | Reads the request, checks access, calls models, picks a view or JSON response | Write SQL, output HTML directly |
| Model | Runs SQL with PDO prepared statements, returns arrays | Read `$_POST`, know about HTML |
| View | Turns data into HTML, escapes every value with `e()` | Call models, write SQL, make decisions about permissions |
| Router | Matches URL and method to a controller action | Contain business logic |
| Core | Shared plumbing (database, env, base classes) | Contain feature code |

If you are unsure where code belongs, ask: "Does it talk to the database? Model. Does it decide what the user sees or is allowed to do? Controller. Does it produce HTML? View."

---

## 2. Local Setup

### Requirements

- Git
- Docker and Docker Compose
- PHP 8.2 or newer with the `pdo_pgsql`, `fileinfo`, `gd`, and `session` extensions
- GitHub CLI (`gh`), optional but used by the issue creation script

### First run

```bash
git clone git@github.com/edomacin-org/forum.git
cd forum

cp .env.example .env              # then edit the values if needed

docker compose up -d              # starts PostgreSQL only
php bin/migrate.php               # creates the tables
php bin/seed.php                  # creates demo users and demo data (development only)
php -S localhost:8000 -t public   # starts the app
```

Open http://localhost:8000. The seed (`db/seeds/001_seed.sql`) creates demo accounts for every role, all with the password `Password123!`:

| Username | Role |
|---|---|
| `nodtill32` | user |
| `mod_sarah_olsen` | moderator |
| `admin_harvest` | admin |

### Configuration

All configuration comes from environment variables. Read them only through `Env::get()`, never with `getenv()` directly.

| Variable | Used by | Notes |
|---|---|---|
| `APP_ENV` | app, seed | `development` or `production`. Seeding only runs in `development`. |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | app, migrate, seed | `localhost` in development, `postgres` in production (set by compose). |
| `VIEW_SALT` | app | Salt for hashing guest IP addresses in view counting. Never commit the real value. |
| `UPLOAD_PATH` | app | Folder for uploaded images. Outside `public/`. |

### Production-like run

```bash
docker compose -f compose.prod.yml up -d --build
```

Migrations and seeds run automatically before the app starts. The seed container overrides `APP_ENV` to `development` (required by `bin/seed.php`) and loads demo accounts with known passwords, so do not use this stack against a real production database. Caddy publishes ports 80/443 and serves `https://polje.org`; the app itself has no published ports. Use this only to check the production image, not for daily development.

---

## 3. Workflow: Issues, Branches, Forks, and Pull Requests

We use GitHub issues to plan work and pull requests to merge it. Nobody pushes directly to `main`.

### 3.1 Who uses which path

- **Team members (Mladen, Jovan):** have write access to the `edomacin-org/forum` repository. Create a branch in the main repository, open a pull request, and ask the other team member to review it.
- **Anyone else (for example, a course assistant or a future contributor):** fork the repository, work in the fork, and open a pull request from the fork to `main`. This is the classic fork workflow.

Both paths end the same way: a reviewed pull request into `main`.

### 3.2 Fork workflow (external contributors)

1. Fork `edomacin-org/forum` on GitHub.
2. Clone your fork and add the original repository as `upstream`:

   ```bash
   git clone git@github.com/edomacin-org/forum.git
   cd forum
   git remote add upstream git@github.com/edomacin-org/forum.git
   ```

3. Keep `main` up to date before you start:

   ```bash
   git fetch upstream
   git checkout main
   git merge upstream/main
   ```

4. Create a branch for your issue (see 3.4), make changes, and push to your fork:

   ```bash
   git checkout -b feat/us-09-like-reply
   # ... make changes ...
   git push -u origin feat/us-09-like-reply
   ```

5. Open a pull request on GitHub from your fork's branch into `edomacin-org/forum:main`.

### 3.3 Branch workflow (team members)

```bash
git checkout main
git pull origin main
git checkout -b feat/us-15-like-reply
# ... make changes ...
git push -u origin feat/us-15-like-reply
```

Then open a pull request from `feat/us-15-like-reply` into `main`.

### 3.4 Branch names

Format: `<type>/<issue-id>-<short-description>`, lowercase, words separated by hyphens.

| Type | Use for | Example |
|---|---|---|
| `feat` | New feature or use case | `feat/us-15-like-reply` |
| `fix` | Bug fix | `fix/us-11-thread-validation` |
| `refactor` | Code change without new behavior | `refactor/base-model-transactions` |
| `db` | Migration or seed change | `db/0005-threads-view-count` |
| `docs` | Documentation only | `docs/contributing` |
| `chore` | Tooling, scripts, configuration | `chore/compose-healthcheck` |

The issue ID is the user story or task ID from the SRS (for example `us-15` for US-15, `task-02` for TASK-02). If there is no issue yet, create one first. Work without an issue is not reviewed.

### 3.5 Before you start

1. Find the issue on GitHub. Check that it has your name assigned.
2. Read the linked use case in `docs/SRS.md`. Note the main flow, the alternative flows, and the functional requirements (FR-xx).
3. If the issue depends on another one (for example, you need the `threads` table from another migration), wait for that pull request to be merged or ask in the issue.
4. If you think the requirement is wrong or incomplete, comment on the issue before writing code. Changes to the SRS are made in a separate pull request that updates `docs/SRS.md`.

### 3.6 Keeping your branch current

Update your branch from `main` at least once a day during active work:

```bash
git fetch origin
git rebase origin/main        # or: git merge origin/main
```

Use `rebase` only on your own branch that nobody else is working on. If you are unsure, use `merge`.

### 3.7 Opening the pull request

- Title: short, in the imperative mood, for example `Add like and unlike for replies`.
- Body: link the issue (`Closes #12`), list what changed, and describe how you tested it.
- Keep one pull request to one issue. Split unrelated changes into separate pull requests.
- Mark the pull request as draft if it is not ready for review.

### 3.8 Merging

- A pull request needs one approving review from the other team member (or a maintainer for external contributions).
- Use "Squash and merge" to keep `main` readable. Write the final commit message clearly.
- Delete the branch after merging.

---

## 4. Commit Messages

Use short, clear commit messages. The first line is at most 72 characters.

```
<type>: <short summary>

<optional body: why the change was made, not what the code does>
```

Examples:

```
feat: add like toggle for replies

Uses INSERT ... ON CONFLICT DO NOTHING so a double click cannot
create two likes. Returns the new count as JSON.
```

```
db: add reply_likes table

Primary key (user_id, reply_id) prevents duplicate likes (SRS FR-LIKE-02).
```

Make small, logical commits. A commit should compile and run on its own where possible.

---

## 5. Coding Rules

These rules apply to all PHP, HTML, CSS, and JavaScript code. Code review checks them.

### 5.1 PHP

- Start every PHP file with `declare(strict_types=1);`.
- Use namespaces that match the folder: `App\Models\BoardModel` lives in `src/models/BoardModel.php`.
- One class per file. Class names are `PascalCase`, methods and variables are `camelCase`.
- Use type declarations on parameters, return values, and properties.
- Use `final` for controllers and models unless they are meant to be extended.
- Do not use `SELECT *`. List the columns you need. Password hashes must never leave the model layer.
- Use prepared statements with named placeholders (`:slug`). Never concatenate user input into SQL.
- Do not add third-party libraries. Use only PHP built-ins and the extensions listed in the requirements (SRS constraint C-01).

### 5.2 Views and output

- Escape every value that comes from the database or the user with `e()`:

  ```php
  <?= e($thread['title']) ?>
  ```

- The only exception is HTML that a view or the layout has built itself, such as `$content` in `layout.php`.
- Views contain no SQL, no calls to models, and no permission checks beyond simple display logic like `if ($currentUser)`.

### 5.3 Controllers

- Access control is done with `requireRole()` from the base controller, never with a custom `if` in every action (SRS NFR-SEC-05).
- Controllers return either a rendered view (`$this->render()`), a redirect (`$this->redirect()`), or JSON (`$this->json()`). They do not `echo` HTML.
- Validate input in the controller before calling the model. Keep validation messages simple and in English.

### 5.4 SQL

- Lowercase keywords are not required, but be consistent inside a file. We use uppercase keywords (`SELECT`, `INSERT`, `WHERE`) and lowercase identifiers.
- Use `RETURNING id` after an insert when you need the new id.
- Put multi-step writes (for example, a thread with images) inside `$this->transaction()` in the model.

### 5.5 JavaScript

- Plain JavaScript, no frameworks or bundlers (SRS constraint C-04).
- Use `fetch` for JSON requests. Send the CSRF token with each state-changing request.
- Keep scripts in `public/js/`, one file per feature area or one `app.js`. Do not put JavaScript in PHP views, except for a small inline script that needs a value from PHP (and then the value must go through `json_encode`).

### 5.6 CSS

- Plain CSS in `public/css/app.css`.
- Layouts must work from 360 px width (SRS NFR-USE-01). Use relative units and `max-width: 100%` on images.

---

## 6. Implementing a Use Case, Step by Step

This section shows how to implement one use case from the SRS across all layers. The example is **UC-09 Like reply** (US-15), which is a good example because it uses a new table, a model, a JSON endpoint, JavaScript, and a view.

The code below is a simplified teaching example. The real implementation is in `ReplyController::like()` / `unlike()`, `ReplyModel::like()` / `unlike()` / `countLikes()`, `src/views/threads/show.php`, and `public/js/app.js`.

Your use case may not use every layer. Skip the steps that do not apply.

### Step 0: Read the requirements

Open `docs/SRS.md` and find:

- UC-09 in section 4.3 (main flow, alternative flows, preconditions)
- FR-LIKE-01 to FR-LIKE-06 in section 3.2.6 (the rules)
- The like flow in section 6.2 (sequence diagram)
- The data model for `reply_likes` in section 3.3

Write down the rules before writing code:

- Only logged-in users can like.
- A user cannot like their own reply.
- A user can like a reply once. A second like does nothing.
- Guests see the count but no button.

### Step 1: Database migration (if the table does not exist)

Migrations live in `db/migrations/` and are applied in name order. Check the highest existing number first:

```bash
ls db/migrations
```

Create a new file with the next number. Never edit a migration that has already been applied.

`db/migrations/0006_create_reply_likes.sql`:

```sql
CREATE TABLE reply_likes (
    user_id    INTEGER     NOT NULL REFERENCES users (id),
    reply_id   INTEGER     NOT NULL REFERENCES replies (id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (user_id, reply_id)
);

CREATE INDEX reply_likes_reply_id_idx ON reply_likes (reply_id);
```

The primary key on `(user_id, reply_id)` makes duplicate likes impossible at the database level (SRS FR-LIKE-02). The index on `reply_id` speeds up counting likes per reply.

Apply it:

```bash
php bin/migrate.php --status
php bin/migrate.php
```

Do not put test data in the migration. If you need demo likes, add them in a seed file (see section 7).

### Step 2: Model

Create the model in `src/models/`. One model per table or concept. Here, `ReplyLikeModel` handles the `reply_likes` table.

`src/models/ReplyLikeModel.php`:

```php
<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ReplyLikeModel extends BaseModel
{
    /**
     * Adds a like. Returns true if a new like was created, false if it existed.
     */
    public function add(int $userId, int $replyId): bool
    {
        $rows = $this->execute(
            'INSERT INTO reply_likes (user_id, reply_id)
             VALUES (:user_id, :reply_id)
             ON CONFLICT (user_id, reply_id) DO NOTHING',
            ['user_id' => $userId, 'reply_id' => $replyId]
        );

        return $rows === 1;
    }

    public function remove(int $userId, int $replyId): bool
    {
        return $this->execute(
            'DELETE FROM reply_likes
              WHERE user_id = :user_id AND reply_id = :reply_id',
            ['user_id' => $userId, 'reply_id' => $replyId]
        ) === 1;
    }

    public function countForReply(int $replyId): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM reply_likes WHERE reply_id = :reply_id',
            ['reply_id' => $replyId]
        );

        return (int) ($row['total'] ?? 0);
    }

    public function hasLiked(int $userId, int $replyId): bool
    {
        return $this->fetchOne(
            'SELECT 1 FROM reply_likes WHERE user_id = :user_id AND reply_id = :reply_id',
            ['user_id' => $userId, 'reply_id' => $replyId]
        ) !== null;
    }
}
```

Notes:

- The model returns plain values (`bool`, `int`), not HTTP responses.
- The "can this user like this reply" rule (not the author, not removed) is checked in the controller or in a small service method that the controller calls. The model only stores data.

### Step 3: Controller

Controllers live in `src/controllers/`. For UC-09 the like endpoint is a JSON action, so it belongs in a `LikeController`. Feature controllers with HTML pages (such as `ThreadController`) are described in the next step.

`src/controllers/LikeController.php`:

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ReplyLikeModel;
use App\Models\ReplyModel;

final class LikeController extends Controller
{
    public function toggle(string $replyId): void
    {
        // Access control: must be logged in and not banned (FR-LIKE-01, FR-AUTH-07)
        $user = $this->requireRole('user', 'moderator', 'admin');

        // CSRF check for state-changing requests (SRS 3.2.1, FR-AUTH-09)
        $this->verifyCsrf();

        $replyId = (int) $replyId;
        $reply = (new ReplyModel())->findVisibleById($replyId);

        if ($reply === null) {
            $this->json(['error' => 'Reply not found.'], 404);
            return;
        }

        if ((int) $reply['user_id'] === (int) $user['id']) {
            $this->json(['error' => 'You cannot like your own reply.'], 403);
            return;
        }

        $likes = new ReplyLikeModel();

        if ($likes->hasLiked($user['id'], $replyId)) {
            $likes->remove($user['id'], $replyId);
            $liked = false;
        } else {
            $likes->add($user['id'], $replyId);
            $liked = true;
        }

        $this->json([
            'liked' => $liked,
            'count' => $likes->countForReply($replyId),
        ]);
    }
}
```

Points to check in a controller:

- `requireRole()` is the first line of every protected action.
- The rule "not your own reply" is enforced on the server, even if the button is hidden in the view.
- Input from the URL is cast to `int` before use.
- The response is JSON. The controller does not render HTML.

`verifyCsrf()` and `ReplyModel::findVisibleById()` are described in the next steps. `verifyCsrf()` is added by TASK-02 in the base controller. `findVisibleById()` is added to `ReplyModel` when the reply feature is implemented, and it returns `null` for deleted or removed replies (FR-LIKE-06).

### Step 4: Route

Routes are registered in `public/index.php`. Each route is one line: HTTP method, URL pattern, and the controller action.

```php
$router->post('/replies/{replyId}/like', [LikeController::class, 'toggle']);
```

Add the `use` statement at the top of `index.php`:

```php
use App\Controllers\LikeController;
```

Conventions for routes:

- Use nouns for resources and verbs only when needed: `/threads/{id}`, `/replies/{id}/like`.
- Use `GET` for reading and `POST` for every change. Do not change data with `GET`.
- The router passes URL parameters to the action in the order they appear, so the action signature must match: `toggle(string $replyId)`.

### Step 5: View and JavaScript

The like button is rendered in the reply view. The view receives the data from the controller that renders the thread page.

`src/views/threads/_reply.php` (a partial included by the thread view):

```php
<?php
/** @var array $reply */
/** @var array|null $currentUser */
/** @var int $likeCount */
/** @var bool $likedByMe */
?>
<article class="reply" id="reply-<?= (int) $reply['id'] ?>">
    <div class="reply-body"><?= e($reply['body']) ?></div>

    <div class="reply-actions">
        <span class="like-count" data-count-for="<?= (int) $reply['id'] ?>">
            <?= (int) $likeCount ?> likes
        </span>

        <?php if ($currentUser && (int) $currentUser['id'] !== (int) $reply['user_id']): ?>
            <button
                type="button"
                class="like-button"
                data-reply-id="<?= (int) $reply['id'] ?>"
                data-liked="<?= $likedByMe ? '1' : '0' ?>">
                <?= $likedByMe ? 'Unlike' : 'Like' ?>
            </button>
        <?php endif; ?>
    </div>
</article>
```

Notes:

- The button is hidden for guests and for the author. The server check in the controller still applies, because hiding a button is not a security measure.
- `data-*` attributes carry the state to JavaScript without inline scripts.

`public/js/likes.js`:

```javascript
document.addEventListener('click', async (event) => {
  const button = event.target.closest('.like-button');
  if (!button) {
    return;
  }

  const replyId = button.dataset.replyId;
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

  button.disabled = true;

  try {
    const response = await fetch(`/replies/${replyId}/like`, {
      method: 'POST',
      headers: {
        'X-CSRF-Token': csrfToken,
        'Accept': 'application/json',
      },
    });

    const data = await response.json();

    if (!response.ok) {
      alert(data.error || 'Something went wrong.');
      return;
    }

    button.dataset.liked = data.liked ? '1' : '0';
    button.textContent = data.liked ? 'Unlike' : 'Like';

    const counter = document.querySelector(`[data-count-for="${replyId}"]`);
    if (counter) {
      counter.textContent = `${data.count} likes`;
    }
  } catch (error) {
    alert('Network error. Please try again.');
  } finally {
    button.disabled = false;
  }
});
```

Notes:

- The script is loaded once in `layout.php` and uses event delegation, so buttons added later still work.
- The CSRF token is read from a `<meta>` tag that the layout prints, and sent as a header.
- The script updates the DOM without reloading the page, as US-15 requires.

Add the meta tag to `layout.php` inside `<head>`:

```php
<meta name="csrf-token" content="<?= e($csrfToken) ?>">
```

The `$csrfToken` variable is provided by the base controller (TASK-02).

### Step 6: Seed data (optional, development only)

If you want demo likes for the demo, add a seed file. It must be idempotent.

`db/seeds/0003_demo_reply_likes.sql`:

```sql
INSERT INTO reply_likes (user_id, reply_id)
SELECT u.id, r.id
  FROM users u
  JOIN replies r ON r.id IN (1, 2)
 WHERE u.username = 'demo_moderator'
ON CONFLICT (user_id, reply_id) DO NOTHING;
```

Run it with `php bin/seed.php`. Seed files are never applied to production.

### Step 7: Test it manually

Follow the checklist in section 8 for the use case. For UC-09 the minimum is:

- [ ] Guest does not see the like button, but sees the count.
- [ ] Logged-in user sees the button on other people's replies only.
- [ ] Clicking Like increases the count without a page reload.
- [ ] Clicking Like again removes the like and decreases the count.
- [ ] A direct `POST /replies/{id}/like` without a CSRF token is rejected.
- [ ] Liking a reply twice in two tabs does not create two rows (check with `psql`).
- [ ] Liking a deleted or removed reply returns 404.

### Step 8: Commit and open the pull request

```bash
git checkout -b feat/us-15-like-reply
git add db/migrations/0006_create_reply_likes.sql \
        src/models/ReplyLikeModel.php \
        src/controllers/LikeController.php \
        src/views/threads/_reply.php \
        public/js/likes.js \
        public/index.php
git commit -m "feat: add like toggle for replies (US-15, UC-09)"
git push -u origin feat/us-15-like-reply
```

Then open the pull request and link the issue with `Closes #<number>`.

---

## Other Common Changes

### Adding a new page (GET route with HTML)

1. Add the route in `public/index.php`: `$router->get('/boards/{slug}/threads/new', [ThreadController::class, 'create']);`
2. Add the action to the controller. It calls the model and renders a view.
3. Create the view in `src/views/<area>/`. Use `e()` for every value.
4. Add the link to the page where users reach it (for example, a button in the board view).

### Adding a new table

1. Create the migration in `db/migrations/` with the next number.
2. Add the table to the ER diagram in `docs/SRS.md` section 3.3 if the design changes. The SRS and the schema must match.
3. Create the model in `src/models/`.
4. Apply with `php bin/migrate.php`.

### Changing an existing table

Create a new migration. Do not edit an old one. Example: `0007_add_locked_to_boards.sql` with `ALTER TABLE boards ADD COLUMN ...`.

### Adding a form that changes data

1. Form uses `method="post"` and includes the hidden CSRF field (once TASK-02 provides it).
2. Route uses `$router->post(...)`.
3. Controller calls `requireRole()`, then `verifyCsrf()`, then validates input.
4. On success, redirect (PRG pattern: POST, then redirect to a GET page). Do not render a page directly after a POST.
5. On validation error, render the form again with the entered values and error messages, with HTTP status 422.

---

## 7. Migrations and Seed Data

| Folder | Runs in | Tracked | Purpose |
|---|---|---|---|
| `db/migrations/` | development and production | yes, in `schema_migrations` | Schema changes |
| `db/seeds/` | development only | no | Demo data |

Rules:

- Name migrations `NNN_short_description.sql`, with the next free number.
- Never change a migration that has been merged into `main`. Add a new one.
- Migrations run inside a transaction. Do not write `BEGIN` or `COMMIT` in the file.
- Do not use `CREATE INDEX CONCURRENTLY`, because it cannot run inside a transaction.
- Seeds must be idempotent (`ON CONFLICT DO NOTHING`), because they are not recorded.
- Never put real user data, real passwords, or real farmer information in a seed.

Useful commands:

```bash
php bin/migrate.php --status                       # which migrations are applied
php bin/migrate.php                                # apply pending migrations
php bin/seed.php                                   # run seeds (development only)
docker compose down -v && docker compose up -d     # reset the dev database completely
```

---

## 8. Testing Before a Pull Request

The project does not use a test framework (SRS constraint C-01). Testing is manual, with checklists that match the SRS.

Before you open a pull request:

1. Reset the dev database and apply everything from scratch:

   ```bash
   docker compose down -v && docker compose up -d
   php bin/migrate.php && php bin/seed.php
   ```

   This proves that your migration works on an empty database.

2. Test each actor that your use case involves. Log in as `demo_user`, `demo_moderator`, and `demo_admin` in separate browser windows (or use a private window for guests).

3. Check the alternative flows in the SRS, not only the happy path. For example, UC-05 has an alternative flow where the board is locked.

4. Check the access rules in SRS section 3.5. A guest should not be able to reach a user-only action by typing the URL.

5. Check the mobile layout at 360 px width (browser developer tools).

6. Check the PHP error log in the terminal where `php -S` runs. There should be no warnings or notices.

7. Check for SQL injection and XSS in your inputs: try `<script>alert(1)</script>` in a title and make sure it is shown as text.

If you add a new use case, add its checklist to the pull request description.

---

## 9. Pull Request Checklist

Copy this into the pull request description and tick it before requesting review.

```markdown
## Summary
<!-- What changed and why. Link the issue: Closes #NN -->

## Requirements
- SRS reference: US-__, UC-__, FR-__
- [ ] Main flow works as described in the SRS
- [ ] Alternative flows checked
- [ ] Access rules checked (SRS 3.5)

## Code
- [ ] `declare(strict_types=1);` in every new PHP file
- [ ] No SQL in controllers or views
- [ ] Prepared statements only, no string concatenation in SQL
- [ ] Every output value escaped with `e()`
- [ ] Protected actions call `requireRole()`
- [ ] State-changing requests check CSRF
- [ ] No `SELECT *`, no password hashes leaving the model layer
- [ ] No new third-party libraries

## Database
- [ ] No migrations added, or the new migration number is the next free one
- [ ] Existing migrations not changed
- [ ] Seed data (if any) is idempotent and development-only
- [ ] Reset and migration tested on an empty database

## Testing
- [ ] Tested as guest, user, moderator, admin where relevant
- [ ] Mobile layout checked at 360 px
- [ ] No PHP warnings in the terminal
```

---

## 10. Code Review

Reviewers check, in this order:

1. **Requirements.** Does the change do what the SRS says? Are the alternative flows handled?
2. **Security.** Access control, CSRF, escaping, prepared statements, no secrets in code.
3. **Layers.** Is SQL only in models? Does the controller stay thin? Does the view stay free of logic?
4. **Database.** Is the migration safe to run on production? Is anything changed that should be a new migration?
5. **Readability.** Clear names, short functions, no dead code, no commented-out code.

How to review:

- Be specific. Point to the line and explain the risk or the requirement.
- Distinguish between "must fix" and "suggestion". Use "nit:" for small style comments.
- Test the change locally if it touches the database, access control, or the UI.
- Approve only when you would be comfortable showing the change in the demo.

How to respond to review:

- Reply to each comment, either with a change or with a reason.
- Push fixes as new commits during review. Squash them only before merging.

---

## 11. Getting Help

- **Unclear requirement:** comment on the issue and tag the other team member. If it changes the SRS, open a pull request that updates `docs/SRS.md`.
- **Setup problem:** check `docker compose logs`, the `.env` values, and that PostgreSQL is healthy (`docker compose ps`).
- **Migration error:** read the message from `bin/migrate.php`. The transaction was rolled back, so the database is in the state before that migration. Fix the file and run again.
- **Something unexpected in the database:** reset the dev database (`docker compose down -v`). Do not reset production.

Thank you for contributing. Keep changes small, follow the SRS, and ask early when something is unclear.
