# Software Requirements Specification

## Forum

| Field | Value |
|---|---|
| Project | Forum |
| Repository | forum |
| Team | Mladen Stanimirovic (2024270810), Jovan Vidovic (2024270139) |
| Document version | 1.0 |
| Status | Draft for team review |
| Language | English (v1). Serbian localization is planned for v2. |

---

## Table of Contents

1. Introduction
2. Overall Description
3. Specific Requirements
4. Use Cases
5. Behavior Models (State Diagrams)
6. Interaction Flows (Sequence Diagrams)
7. User Stories
8. Work Breakdown and Ownership
9. Open Issues and Future Work

---

## 1. Introduction

### 1.1 Purpose

This document specifies the requirements for the Forum, a discussion forum for farmers. It is written for the two developers of the project, for the course instructor who evaluates it, and for any new team member who joins the project later. A reader who finishes this document should understand what the system does, who uses it, how the data is organized, what each module is responsible for, and where to find the details of each feature.

### 1.2 Scope

The Forum lets farmers discuss plant diseases, pests, crops, equipment, weather, and other farming topics. The forum is organized into boards (for example, "Plant diseases" or "Livestock"). Each board contains threads. A thread starts with an opening post stored in the thread itself, followed by replies. Users can attach up to three images to a thread or a reply.

The forum is one part of the platform. It is developed as a separate application with its own database, and it is deployed next to the other platform services. Version 1 is in English. Version 2 adds Serbian localization.

Version 1 includes:

- Guest browsing of boards, threads, and replies
- User registration, login, and logout
- Creating, editing, and deleting one's own threads and replies (deletion shows as `[deleted]`)
- Image attachments on threads and replies (JPEG, PNG, WebP, maximum three per post)
- Liking replies (one like per user per reply)
- View counting for threads
- Reporting threads and replies
- Moderation: locking, pinning, and removing content, and handling reports
- Administration: user roles, blocking users, and managing boards

Version 1 does not include private messages, notifications, search across the whole forum, email verification, or password reset. These are listed in Section 9.

### 1.3 Definitions, Acronyms, and Abbreviations

| Term | Meaning |
|---|---|
| Guest | A visitor who has not logged in. Can read content only. |
| User | A registered and logged-in farmer. Can create content and interact with it. |
| Moderator | A user with the `moderator` role. Moderates content on all boards. |
| Admin | A user with the `admin` role. Has all moderator rights, plus user and board management. |
| Board | A top-level category of the forum. |
| Thread | A discussion topic inside a board. Contains an opening post (`threads.body`). |
| Reply | A response to a thread. |
| Opening post | The first message of a thread, stored in the `threads.body` column. |
| Attachment | An image uploaded with a thread or a reply. |
| Soft delete | Marking content as deleted without removing the row from the database. |
| `[deleted]` | Public label for content the author deleted. |
| `[removed]` | Public label for content removed by a moderator or admin. |
| MVC | Model-View-Controller, the architecture used by the project. |
| CSRF | Cross-Site Request Forgery. |
| PDO | PHP Data Objects, the database access layer used without third-party libraries. |
| GD | The PHP image library extension used for image re-encoding. |
| finfo | The PHP extension used to detect the real MIME type of a file. |
| IEEE 830 | IEEE Recommended Practice for Software Requirements Specifications. |

### 1.4 References

1. IEEE Std 830-1998, IEEE Recommended Practice for Software Requirements Specifications.
2. PostgreSQL Documentation, https://www.postgresql.org/docs/
3. PHP Manual, https://www.php.net/manual/en/
4. Docker Compose Specification, https://docs.docker.com/compose/
5. OWASP Top 10, https://owasp.org/www-project-top-ten/

### 1.5 Document Overview and Reading Guide

This document has nine sections. A new team member should read them in this order:

1. Section 2 explains the big picture: actors, constraints, and architecture.
2. Section 3 lists every requirement with an ID, including the data model and access rules.
3. Section 4 describes each use case step by step.
4. Sections 5 and 6 show how content changes state and how the main flows move through the code.
5. Section 7 translates the use cases into user stories with acceptance criteria.
6. Section 8 shows who owns which part of the work.

Requirement IDs follow the pattern `FR-<MODULE>-<NN>` for functional requirements and `NFR-<NAME>-<NN>` for nonfunctional requirements. Use case IDs are `UC-<NN>`. User story IDs are `US-<NN>`.

Diagrams are written in Mermaid. GitHub, GitLab, and most Markdown viewers render them directly. Use case diagrams are not a native Mermaid type, so Section 4 draws them as flowcharts with a system boundary.

---

## 2. Overall Description

### 2.1 Product Perspective

The forum is a standalone web application written in PHP and PostgreSQL. It follows the MVC pattern and does not use third-party PHP libraries. The frontend is plain HTML, CSS, and JavaScript. The forum does not share its database with other platform services. Authentication is local to the forum in version 1. Single sign-on with the platform is out of scope for v1.

### 2.2 Product Functions

The main functions of the system are:

- Show the list of boards and the threads in each board
- Show a thread with its opening post, replies, images, likes, and view count
- Register, log in, and log out
- Create threads and replies with up to three images
- Edit and delete one's own content
- Like replies
- Report content
- Moderate content on all boards: lock, pin, remove, and handle reports
- Administer users (roles and blocking) and boards

### 2.3 Actors and User Characteristics

| Actor | Description | Technical level | Authentication |
|---|---|---|---|
| Guest | Anyone visiting the site without an account | Varies, often a casual visitor | Not required |
| User | A registered farmer who participates in discussions | Basic web use, often on a phone | Required |
| Moderator | A trusted user who keeps discussions clean | Basic to intermediate | Required, role `moderator` |
| Admin | The person responsible for the whole forum | Intermediate | Required, role `admin` |

Inheritance: Moderator inherits all User rights. Admin inherits all Moderator rights. Guest rights are a subset of User rights.

Mobile use is important. Many farmers will use the forum on a phone in the field, often with a slow connection. The UI must be usable on small screens.

### 2.4 Constraints

- **C-01 Language.** PHP for the backend. No third-party PHP libraries or frameworks. Only the standard library and built-in extensions (PDO, finfo, GD, session) are allowed.
- **C-02 Architecture.** The code follows MVC. Controllers do not contain SQL. Models do not output HTML. Views do not contain business rules.
- **C-03 Database.** PostgreSQL. No other database engine.
- **C-04 Frontend.** Plain HTML, CSS, and JavaScript. No frontend frameworks or bundlers.
- **C-05 Containers.** The development environment runs PostgreSQL in Docker through `compose.yml`. The production environment runs PostgreSQL and the PHP application (Apache) through `compose.prod.yml`.
- **C-06 Schedule.** The project has a deadline of a few weeks. Features are prioritized by the MoSCoW method in Section 8.
- **C-07 Language of the interface.** English only in v1.

### 2.5 Assumptions and Dependencies

- Users have a modern browser with JavaScript enabled.
- The server runs PHP 8.2 or newer with the PDO (pgsql), finfo, GD, and session extensions.
- Images are uploaded from phones and cameras. Many of them contain EXIF metadata, including GPS coordinates.
- The forum has a small to medium number of users (hundreds, not hundreds of thousands) in v1.
- The system is hosted on one server. Horizontal scaling is not required.

### 2.6 System Architecture

The application uses a front controller and separates the code into models, views, and controllers.

```mermaid
flowchart LR
    Browser["Browser (HTML, CSS, JS)"] -->|HTTP request| FC["public/index.php (front controller)"]
    FC --> Router["Router"]
    Router --> Guard["Auth and CSRF guard"]
    Guard --> Ctrl["Controller (src/controllers)"]
    Ctrl --> Model["Model (src/models)"]
    Model -->|PDO prepared statements| DB[("PostgreSQL")]
    Ctrl --> View["View (src/views)"]
    Ctrl -->|JSON for like requests| Browser
    View -->|HTML| Browser
    Ctrl --> Upload["Image service (src/models or src/services)"]
    Upload --> FS[("Private uploads directory")]
```

Folder layout:

```
forum/
├── public/          index.php (front controller), css/, js/
├── src/
│   ├── controllers/
│   ├── models/
│   └── views/
├── docs/            SRS.md
├── compose.yml      development (PostgreSQL only)
├── compose.prod.yml production (PostgreSQL, PHP with Apache)
└── README.md
```

The public folder is the only folder exposed by the web server. Uploaded images are stored outside `public/` and are served through a controller that checks access rules.

---

## 3. Specific Requirements

### 3.1 External Interface Requirements

#### 3.1.1 User Interfaces

The system has the following pages. All pages must work on screens from 360 px wide and up.

| Page | Route | Actors |
|---|---|---|
| Home (list of boards) | `/` | All |
| Board (list of threads) | `/b/{slug}` | All |
| Thread (opening post and replies) | `/threads/{id}` | All |
| New thread form | `/b/{slug}/new` | User, Moderator, Admin |
| Reply form (on thread page) | `/threads/{id}/replies` | User, Moderator, Admin |
| Login | `/login` | Guest |
| Registration | `/register` | Guest |
| Edit own post | `/threads/{id}/edit`, `/replies/{id}/edit` | Author |
| Report form (on thread page) | `/threads/{id}/report`, `/replies/{id}/report` | User, Moderator, Admin |
| Like and unlike (fetch, JSON) | `/replies/{id}/like`, `/replies/{id}/unlike` | User, Moderator, Admin |
| Moderation queue | `/moderation/reports` | Moderator, Admin |
| Admin: users and boards | `/admin` | Admin |
| Admin: statistics | `/admin/statistics` | Admin |

#### 3.1.2 Hardware Interfaces

None. The application runs on a standard server and is accessed by a browser.

#### 3.1.3 Software Interfaces

- PostgreSQL 18 (database)
- PHP 8.2 or newer with PDO (pgsql), finfo, GD, and session extensions
- Apache 2.4 with `mod_rewrite` (production container)
- Docker and Docker Compose (development and production environments)

#### 3.1.4 Communications Interfaces

- HTTP and HTTPS. Production must use HTTPS.
- Like requests use `fetch` with JSON responses. All other actions use standard HTML forms with `POST`.

### 3.2 Functional Requirements

#### 3.2.1 Authentication and Accounts (module AUTH, owner: Mladen)

- **FR-AUTH-01** A guest can register with a username, email, and password.
- **FR-AUTH-02** Usernames are unique, 3 to 20 characters, letters, digits, and underscores only. Emails are unique and valid.
- **FR-AUTH-03** Passwords have at least 8 characters. They are stored only as hashes using `password_hash()`.
- **FR-AUTH-04** A registered user can log in with username or email and password.
- **FR-AUTH-05** After five failed login attempts for the same account within 15 minutes, the login is temporarily blocked for 15 minutes.
- **FR-AUTH-06** A logged-in user can log out. Logout destroys the session.
- **FR-AUTH-07** A banned user cannot log in. A banned user who is already logged in is logged out on the next request.
- **FR-AUTH-08** Session IDs are regenerated after login.
- **FR-AUTH-09** Every state-changing form and every `fetch` request that changes state carries a CSRF token, which the server validates.

#### 3.2.2 User Management (module USR, owner: Mladen)

- **FR-USR-01** An admin can list all users with their role and banned status.
- **FR-USR-02** An admin can change a user's role between `user`, `moderator`, and `admin`.
- **FR-USR-03** An admin can block (`is_banned = true`) and unblock a user.
- **FR-USR-04** An admin cannot remove their own admin role or block their own account.
- **FR-USR-05** Blocking a user does not delete their content. Their threads and replies stay on the forum.
- **FR-USR-06** The system always keeps at least one admin account.

#### 3.2.3 Boards (module BRD, owner: Mladen)

- **FR-BRD-01** The home page lists all boards ordered by `position`.
- **FR-BRD-02** Each board has a unique `slug` used in its URL.
- **FR-BRD-03** An admin can create, rename, describe, reorder, and lock boards.
- **FR-BRD-04** A locked board does not accept new threads or replies. It remains readable.
- **FR-BRD-05** Moderators can see and moderate all boards. They cannot create or delete boards.

#### 3.2.4 Threads (module THR, owner: Jovan)

- **FR-THR-01** A guest can view any thread that is not removed.
- **FR-THR-02** A user can create a thread on an unlocked board with a title (5 to 150 characters) and an opening post body (10 to 10000 characters).
- **FR-THR-03** A user can attach up to three images when creating a thread (see module ATT).
- **FR-THR-04** The thread list on a board is sorted by pinned first, then by `last_activity_at` descending.
- **FR-THR-05** The thread list is paginated with 20 threads per page.
- **FR-THR-06** A thread page shows the opening post, its images, the view count, and replies in ascending order of `created_at`, paginated with 20 replies per page.
- **FR-THR-07** The author of a thread can edit its title and body. The system sets `edited_at`.
- **FR-THR-08** The author of a thread can delete it. The thread is then shown as `[deleted]` (see Section 3.2.9).
- **FR-THR-09** A moderator or admin can lock a thread. A locked thread accepts no new replies. Its author can still read it and delete it.
- **FR-THR-10** A moderator or admin can pin a thread. Pinned threads appear first in their board.
- **FR-THR-11** A moderator or admin can remove a thread. It is shown as `[removed]` (see Section 3.2.9).
- **FR-THR-12** `last_activity_at` is updated when a new reply is added.

#### 3.2.5 Replies (module REP, owner: Jovan)

- **FR-REP-01** A user can reply to an unlocked thread on an unlocked board. Reply body is 1 to 10000 characters.
- **FR-REP-02** A user can attach up to three images to a reply (see module ATT).
- **FR-REP-03** The author of a reply can edit its body. The system sets `edited_at`.
- **FR-REP-04** The author of a reply can delete it. It is then shown as `[deleted]`.
- **FR-REP-05** A moderator or admin can remove a reply. It is then shown as `[removed]`.
- **FR-REP-06** A deleted or removed reply stays in its place in the thread, so the flow of the discussion is preserved.

#### 3.2.6 Likes (module LIKE, owner: Jovan)

- **FR-LIKE-01** A logged-in user can like a reply. A user cannot like their own reply.
- **FR-LIKE-02** A user can like a given reply only once. Liking twice has no effect.
- **FR-LIKE-03** A user can remove their like.
- **FR-LIKE-04** Like and unlike requests are sent with `fetch` and return the new like count as JSON.
- **FR-LIKE-05** Guests see the like count but cannot like.
- **FR-LIKE-06** Likes on removed or deleted replies are not counted in the public count and cannot be changed.

#### 3.2.7 Thread Views (module VIEW, owner: Jovan)

- **FR-VIEW-01** Each thread view is counted at most once per user per day.
- **FR-VIEW-02** For logged-in users, the view is recorded with `user_id`.
- **FR-VIEW-03** For guests, the view is recorded with `ip_hash`, which is a salted hash of the IP address. The raw IP address is never stored.
- **FR-VIEW-04** The public view count is stored in `threads.view_count` and is updated on each new unique daily view.

#### 3.2.8 Reports (module RPT, owner: Jovan)

- **FR-RPT-01** A logged-in user can report a thread or a reply with a reason from a fixed list: spam, harassment, misinformation, offensive, other.
- **FR-RPT-02** A user can report the same content only once while the report is open.
- **FR-RPT-03** A user cannot report their own content.
- **FR-RPT-04** A report has the status `open`, `in_review`, `resolved`, or `dismissed`.
- **FR-RPT-05** Moderators and admins see all open and in-review reports in the moderation queue.
- **FR-RPT-06** When a moderator resolves a report, they can remove the content. The report is then marked `resolved` and `handled_by` is set.
- **FR-RPT-07** When a moderator dismisses a report, the content stays. The report is marked `dismissed` and `handled_by` is set.

#### 3.2.9 Moderation and Content Removal (module MOD, owner: Jovan)

- **FR-MOD-01** Author deletion sets `deleted_at` and leaves `removed_by` empty. Public display shows `[deleted]`.
- **FR-MOD-02** Moderator or admin removal sets `deleted_at` and sets `removed_by` to the moderator's id. Public display shows `[removed]`.
- **FR-MOD-03** The original body of deleted or removed content is never shown to guests or regular users. It is visible only to moderators and admins.
- **FR-MOD-04** Deleted and removed content keeps its author id in the database for integrity and reports, but the public display does not show the author's name.
- **FR-MOD-05** Every moderation action (lock, unlock, pin, unpin, remove, dismiss, resolve) is recorded in the audit log table (`audit_log` is planned for v1 if time allows, otherwise it is v2).

#### 3.2.10 Image Attachments (module ATT, owner: Mladen)

- **FR-ATT-01** A thread or reply can have at most three attachments. The limit is checked in the application at upload time and again on insert.
- **FR-ATT-02** Accepted formats are JPEG, PNG, and WebP. The MIME type is detected with `finfo` from the file content, not from the file name.
- **FR-ATT-03** The maximum size of one image is 5 MB.
- **FR-ATT-04** Every image is re-encoded on the server with GD. This removes non-image content and EXIF metadata, including GPS data.
- **FR-ATT-05** Images are stored outside `public/` with random file names. The original file name is never used.
- **FR-ATT-06** Images are served through a controller. The controller checks that the content is visible to the requesting user. Images of deleted or removed content are not served to regular users.
- **FR-ATT-07** The `attachments` table stores `id`, `user_id`, `thread_id` or `reply_id` (exactly one is set), `file_path`, `mime`, `width`, `height`, and `created_at`.
- **FR-ATT-08** If a post fails validation, no attachment rows are written and no files remain on disk.

### 3.3 Data Requirements

The data model has eight tables. The `board_moderators` table does not exist. Moderators have a global role.

```mermaid
erDiagram
    USERS ||--o{ THREADS : "creates"
    BOARDS ||--o{ THREADS : "contains"
    THREADS ||--o{ REPLIES : "has"
    USERS ||--o{ REPLIES : "writes"
    REPLIES ||--o{ REPLY_LIKES : "receives"
    USERS ||--o{ REPLY_LIKES : "gives"
    THREADS ||--o{ THREAD_VIEWS : "records"
    USERS ||--o{ THREAD_VIEWS : "viewed by"
    USERS ||--o{ REPORTS : "files"
    THREADS ||--o{ REPORTS : "target of"
    REPLIES ||--o{ REPORTS : "target of"
    USERS ||--o{ REPORTS : "handles"
    THREADS ||--o{ ATTACHMENTS : "has"
    REPLIES ||--o{ ATTACHMENTS : "has"
    USERS ||--o{ ATTACHMENTS : "uploads"

    USERS {
        int id PK
        varchar username UK
        varchar email UK
        varchar password_hash
        varchar role "user, moderator, admin"
        boolean is_banned
        timestamp created_at
    }

    BOARDS {
        int id PK
        varchar name
        varchar slug UK
        text description
        int position
        boolean is_locked
    }

    THREADS {
        int id PK
        int board_id FK
        int user_id FK
        varchar title
        text body
        int view_count
        boolean is_pinned
        boolean is_locked
        timestamp created_at
        timestamp edited_at
        timestamp last_activity_at
        timestamp deleted_at
        int removed_by FK "nullable"
    }

    REPLIES {
        int id PK
        int thread_id FK
        int user_id FK
        text body
        timestamp created_at
        timestamp edited_at
        timestamp deleted_at
        int removed_by FK "nullable"
    }

    REPLY_LIKES {
        int user_id PK, FK
        int reply_id PK, FK
        timestamp created_at
    }

    THREAD_VIEWS {
        int id PK
        int thread_id FK
        int user_id FK "nullable"
        varchar ip_hash "nullable"
        date viewed_on
    }

    REPORTS {
        int id PK
        int reporter_id FK
        int thread_id FK "nullable"
        int reply_id FK "nullable"
        varchar reason
        varchar status "open, in_review, resolved, dismissed"
        int handled_by FK "nullable"
        timestamp created_at
        timestamp resolved_at
    }

    ATTACHMENTS {
        int id PK
        int user_id FK
        int thread_id FK "nullable"
        int reply_id FK "nullable"
        varchar file_path
        varchar mime
        int width
        int height
        timestamp created_at
    }
```

Data rules that are enforced in the database:

- `users.role` has a CHECK constraint with values `user`, `moderator`, `admin`.
- `reply_likes` has a primary key `(user_id, reply_id)`.
- `thread_views` has a unique constraint on `(thread_id, user_id, viewed_on)` and on `(thread_id, ip_hash, viewed_on)`.
- `reports` has a CHECK constraint that exactly one of `thread_id` and `reply_id` is set.
- `attachments` has a CHECK constraint that exactly one of `thread_id` and `reply_id` is set.
- `threads` and `replies` have indexes on `(board_id, last_activity_at DESC)` and `(thread_id, created_at)` respectively.

Retention: content is never physically deleted by the application in v1. Soft deletion is used for all user content.

### 3.4 Nonfunctional Requirements

- **NFR-PERF-01** A board or thread page loads in under 1 second on a local test server with 10,000 replies in the database.
- **NFR-PERF-02** Image re-encoding and saving for three images of 5 MB each completes within 5 seconds.
- **NFR-SEC-01** All SQL uses PDO prepared statements.
- **NFR-SEC-02** All output is escaped with `htmlspecialchars()` in views.
- **NFR-SEC-03** Passwords are hashed with `password_hash()` using the default algorithm.
- **NFR-SEC-04** Session cookies are `HttpOnly`, `SameSite=Lax`, and `Secure` in production.
- **NFR-SEC-05** Access control is checked in one place (a base controller method or a `Gate` class), not repeated in every controller.
- **NFR-SEC-06** Raw IP addresses are never stored. Only salted hashes are stored.
- **NFR-SEC-07** The uploads directory is not inside `public/`, and PHP files cannot be executed from the uploads path.
- **NFR-USE-01** The interface works on screens from 360 px wide. Buttons and form fields are at least 44 px tall on touch devices.
- **NFR-USE-02** Error messages are shown next to the field or at the top of the form, in plain English.
- **NFR-REL-01** A failed database write does not leave orphan attachment files on disk.
- **NFR-REL-02** The application starts with `docker compose up` in the development and production environments without manual setup beyond copying the `.env` file.
- **NFR-MAIN-01** Each controller, model, and view has one responsibility. Controllers do not contain SQL.
- **NFR-MAIN-02** Configuration (database credentials, salt for IP hashing, upload path) is read from environment variables.
- **NFR-PORT-01** The application runs on Linux and macOS for development and in a Linux container in production.

### 3.5 Access Control Matrix

| Action | Guest | User | Moderator | Admin |
|---|:---:|:---:|:---:|:---:|
| View boards and threads | Yes | Yes | Yes | Yes |
| Register and log in | Yes | Yes | Yes | Yes |
| Create thread or reply | No | Yes | Yes | Yes |
| Edit or delete own content | No | Yes | Yes | Yes |
| Like a reply | No | Yes | Yes | Yes |
| Report content | No | Yes | Yes | Yes |
| Lock or pin a thread | No | No | Yes | Yes |
| Remove any thread or reply | No | No | Yes | Yes |
| Handle reports | No | No | Yes | Yes |
| Change user roles | No | No | No | Yes |
| Block or unblock users | No | No | No | Yes |
| Create, edit, lock boards | No | No | No | Yes |

---

## 4. Use Cases

### 4.1 Use Case Diagram

Mermaid does not have a native use case diagram type, so the diagram below is drawn as a flowchart with a system boundary. Arrows from an actor point to the use cases that actor can perform. Admin arrows show only the additional admin use cases, because Admin inherits Moderator and User rights.

```mermaid
flowchart LR
    Guest(["Guest"])
    User(["User"])
    Mod(["Moderator"])
    Admin(["Admin"])

    subgraph Forum ["Forum"]
        UC01(["UC-01 Browse boards"])
        UC02(["UC-02 View thread"])
        UC03(["UC-03 Register"])
        UC04(["UC-04 Log in and out"])
        UC05(["UC-05 Create thread"])
        UC06(["UC-06 Reply to thread"])
        UC07(["UC-07 Edit own post"])
        UC08(["UC-08 Delete own post"])
        UC09(["UC-09 Like reply"])
        UC10(["UC-10 Report content"])
        UC11(["UC-11 Handle report"])
        UC12(["UC-12 Lock or unlock thread"])
        UC13(["UC-13 Pin or unpin thread"])
        UC14(["UC-14 Remove content"])
        UC15(["UC-15 Block or unblock user"])
        UC16(["UC-16 Change user role"])
        UC17(["UC-17 Manage boards"])
        UC18(["UC-18 Upload attachments"])
    end

    Guest --> UC01
    Guest --> UC02
    Guest --> UC03
    Guest --> UC04

    User --> UC05
    User --> UC06
    User --> UC07
    User --> UC08
    User --> UC09
    User --> UC10
    User --> UC18

    Mod --> UC11
    Mod --> UC12
    Mod --> UC13
    Mod --> UC14

    Admin --> UC15
    Admin --> UC16
    Admin --> UC17
```

Include relationships: UC-05 and UC-06 include UC-18 when the user adds images. UC-11 includes UC-14 when a moderator decides to remove the reported content.

### 4.2 Use Case Summary

| ID | Name | Primary actor | Owner | Priority |
|---|---|---|---|---|
| UC-01 | Browse boards | Guest, User, Moderator, Admin | Mladen | Must |
| UC-02 | View thread | Guest, User, Moderator, Admin | Jovan | Must |
| UC-03 | Register | Guest | Mladen | Must |
| UC-04 | Log in and out | Guest, User, Moderator, Admin | Mladen | Must |
| UC-05 | Create thread | User | Jovan (content), Mladen (images) | Must |
| UC-06 | Reply to thread | User | Jovan (content), Mladen (images) | Must |
| UC-07 | Edit own post | User | Jovan | Must |
| UC-08 | Delete own post | User | Jovan | Must |
| UC-09 | Like reply | User | Jovan | Should |
| UC-10 | Report content | User | Jovan | Must |
| UC-11 | Handle report | Moderator | Jovan | Must |
| UC-12 | Lock or unlock thread | Moderator | Jovan | Should |
| UC-13 | Pin or unpin thread | Moderator | Jovan | Could |
| UC-14 | Remove content | Moderator | Jovan | Must |
| UC-15 | Block or unblock user | Admin | Mladen | Must |
| UC-16 | Change user role | Admin | Mladen | Must |
| UC-17 | Manage boards | Admin | Mladen | Must |
| UC-18 | Upload attachments | User | Mladen | Should |

### 4.3 Use Case Details

**UC-01 Browse boards**

- Actors: Guest, User, Moderator, Admin
- Preconditions: none
- Main flow:
  1. The actor opens `/`.
  2. The system loads all boards ordered by `position`.
  3. The system shows each board with its name and description.
  4. The actor selects a board.
  5. The system opens `/b/{slug}` and lists threads (pinned first, then by `last_activity_at`).
- Alternative flow: if no boards exist, the system shows a message that there are no boards yet.
- Postconditions: none.

**UC-02 View thread**

- Actors: Guest, User, Moderator, Admin
- Preconditions: thread exists and is not removed.
- Main flow:
  1. The actor opens `/threads/{id}`.
  2. The system shows the opening post and its images.
  3. The system records a view if the view rule is met (FR-VIEW-01 to FR-VIEW-04).
  4. The system shows replies, 20 per page.
  5. For deleted replies, the system shows `[deleted]`. For removed replies, it shows `[removed]`.
- Alternative flow A: the thread is removed. Regular users and guests see `[removed]`. Moderators see the original content with a removal notice.
- Alternative flow B: the thread does not exist. The system shows a 404 page.

**UC-03 Register**

- Actors: Guest
- Main flow:
  1. The guest opens `/register`.
  2. The guest enters username, email, and password.
  3. The system validates the input and checks that the username and email are not taken.
  4. The system stores the user with role `user` and hashes the password.
  5. The system logs the user in and redirects to the home page.
- Alternative flow: validation fails. The system shows errors next to the fields, and the entered username and email are kept.

**UC-04 Log in and out**

- Actors: Guest (log in), User, Moderator, Admin (log out)
- Main flow (log in):
  1. The actor opens `/login` and enters username or email and password.
  2. The system checks the credentials and the banned status.
  3. The system regenerates the session ID and stores the user id and role.
  4. The system redirects to the previous page.
- Alternative flow A: wrong password. The system shows a generic message "Invalid username or password" and increments the failed attempt counter.
- Alternative flow B: the account is blocked by the failed attempt rule (FR-AUTH-05). The system shows a message with the time left.
- Alternative flow C: the account is banned. The system shows "This account is blocked."
- Main flow (log out): the actor clicks Log out. The system destroys the session and redirects to the home page.

**UC-05 Create thread**

- Actors: User (and Moderator, Admin through inheritance)
- Preconditions: the actor is logged in, not banned, and the board is not locked.
- Main flow:
  1. The actor opens the new thread form on a board.
  2. The actor enters a title, a body, and optionally up to three images.
  3. The system validates the CSRF token and the input length (FR-THR-02).
  4. If images are present, the system runs UC-18.
  5. The system stores the thread in one transaction together with the attachment rows.
  6. The system redirects to the new thread.
- Alternative flow A: validation fails. The form is shown again with the entered values and error messages. Uploaded files are not saved.
- Alternative flow B: the board is locked. The system shows a message and does not show the form.

**UC-06 Reply to thread**

- Actors: User (and Moderator, Admin through inheritance)
- Preconditions: the actor is logged in, not banned, the thread is not locked, and the board is not locked.
- Main flow:
  1. The actor writes a reply on the thread page and optionally attaches up to three images.
  2. The system validates the CSRF token and input (FR-REP-01).
  3. If images are present, the system runs UC-18.
  4. The system stores the reply and attachment rows in one transaction.
  5. The system updates `threads.last_activity_at`.
  6. The system redirects to the reply anchor on the thread page.
- Alternative flow: the thread is locked. The reply form is not shown, and a message says the thread is locked.

**UC-07 Edit own post**

- Actors: User (author of the thread or reply)
- Main flow:
  1. The author opens the edit form.
  2. The system checks that the actor is the author and the content is not deleted or removed.
  3. The author changes the text and saves.
  4. The system updates the body and sets `edited_at`.
- Alternative flow: the content is removed by a moderator. The edit form is not available.

**UC-08 Delete own post**

- Actors: User (author)
- Main flow:
  1. The author selects Delete and confirms in a dialog.
  2. The system sets `deleted_at` and leaves `removed_by` empty.
  3. The public view shows `[deleted]`. The author name is hidden.
  4. Thread replies remain in place.
- Postconditions: the body is hidden from public view but kept in the database.

**UC-09 Like reply**

- Actors: User
- Preconditions: the actor is logged in and is not the author of the reply.
- Main flow:
  1. The actor clicks the like button on a reply.
  2. The browser sends a `fetch` POST with the CSRF token.
  3. The system inserts a row into `reply_likes` with `ON CONFLICT DO NOTHING`.
  4. The system returns the new like count as JSON.
  5. The browser updates the button and the count without reloading the page.
- Alternative flow A: the actor already liked the reply. The like is not added twice and the count is returned.
- Alternative flow B: the actor clicks again. The like is removed and the count is updated.

**UC-10 Report content**

- Actors: User
- Main flow:
  1. The actor opens the report form for a thread or reply.
  2. The actor selects a reason and submits.
  3. The system checks that the actor did not already report this content while the report is open, and that the actor is not the author.
  4. The system inserts a report with status `open`.
- Alternative flow: the same user already has an open report for this content. The system shows "You have already reported this content."

**UC-11 Handle report**

- Actors: Moderator (and Admin)
- Main flow:
  1. The moderator opens the moderation queue.
  2. The system lists open and in-review reports, oldest first.
  3. The moderator opens a report and reads the reported content.
  4. The moderator chooses one of: resolve (and remove the content, UC-14), or dismiss.
  5. The system sets `status`, `handled_by`, and `resolved_at`.
- Alternative flow: the moderator marks the report as in review and comes back later. The status changes to `in_review`.

**UC-12 Lock or unlock thread**

- Actors: Moderator (and Admin)
- Main flow: the moderator opens a thread, selects Lock or Unlock, and confirms. The system sets `is_locked`. Locked threads show a notice and do not accept replies.

**UC-13 Pin or unpin thread**

- Actors: Moderator (and Admin)
- Main flow: the moderator selects Pin or Unpin on a thread. The system sets `is_pinned`. Pinned threads appear first in the board list.

**UC-14 Remove content**

- Actors: Moderator (and Admin)
- Main flow:
  1. The moderator selects Remove on a thread or reply, either directly or from a report (UC-11).
  2. The system sets `deleted_at` and sets `removed_by` to the moderator's id.
  3. The public view shows `[removed]`.
  4. The original body remains visible only to moderators and admins.

**UC-15 Block or unblock user**

- Actors: Admin
- Main flow:
  1. The admin opens `/admin` and finds the user in the user list.
  2. The admin selects Block or Unblock.
  3. The system sets `is_banned`.
  4. The system prevents login and logs out the user on the next request.
- Alternative flow: the admin tries to block their own account. The system refuses (FR-USR-04).

**UC-16 Change user role**

- Actors: Admin
- Main flow: the admin finds the user in `/admin`, selects a new role, and saves. The system updates `role`.
- Alternative flow: the admin tries to remove their own admin role, or to remove the last admin. The system refuses (FR-USR-04, FR-USR-06).

**UC-17 Manage boards**

- Actors: Admin
- Main flow: the admin opens `/admin`, creates or edits a board (name, slug, description, position), or locks it. The system validates that the slug is unique and URL-safe.

**UC-18 Upload attachments**

- Actors: User (included in UC-05 and UC-06)
- Main flow:
  1. The system receives up to three files.
  2. For each file, the system checks the size (5 MB or less).
  3. The system detects the MIME type with `finfo` and checks that it is JPEG, PNG, or WebP.
  4. The system re-encodes the image with GD, which removes metadata.
  5. The system saves the file under a random name in the private uploads directory.
  6. The system returns the file records to the calling use case.
- Alternative flow A: a file fails validation. The whole post is rejected, and any files already written in this request are deleted.
- Alternative flow B: more than three files are sent. The system rejects the post.

---

## 5. Behavior Models (State Diagrams)

### 5.1 Thread Lifecycle

A thread is in one of the states below. Pinned is a separate flag and does not change the state.

```mermaid
stateDiagram-v2
    [*] --> Active : created
    Active --> Locked : moderator locks
    Locked --> Active : moderator unlocks
    Active --> DeletedByAuthor : author deletes
    Locked --> DeletedByAuthor : author deletes
    Active --> RemovedByModerator : moderator removes
    Locked --> RemovedByModerator : moderator removes
    DeletedByAuthor --> [*]
    RemovedByModerator --> [*]
```

Notes:

- `DeletedByAuthor` and `RemovedByModerator` are final in v1. Restoring content is out of scope.
- A thread can be pinned in the `Active` or `Locked` state. Pinning does not change the state.

### 5.2 Report Lifecycle

```mermaid
stateDiagram-v2
    [*] --> Open : user submits report
    Open --> InReview : moderator opens report
    Open --> Dismissed : moderator dismisses
    InReview --> Dismissed : moderator dismisses
    Open --> Resolved : moderator resolves
    InReview --> Resolved : moderator resolves
    Resolved --> [*]
    Dismissed --> [*]
```

### 5.3 User Account Status

```mermaid
stateDiagram-v2
    [*] --> Active : registration
    Active --> Blocked : admin blocks
    Blocked --> Active : admin unblocks
    Active --> [*] : (no deletion in v1)
```

---

## 6. Interaction Flows (Sequence Diagrams and Process Flows)

### 6.1 Creating a Thread with Images

```mermaid
sequenceDiagram
    actor U as User
    participant B as Browser
    participant C as ThreadController
    participant V as CsrfAndAuthGuard
    participant I as ImageService
    participant T as ThreadModel
    participant A as AttachmentModel
    participant DB as PostgreSQL
    participant FS as Uploads folder

    U->>B: Fills title, body, selects 2 images
    B->>C: POST /b/{slug}/new
    C->>V: Check session, role, CSRF token
    V-->>C: OK
    C->>C: Validate title and body length
    loop each image
        C->>I: store(file)
        I->>I: Check size and finfo MIME type
        I->>I: Re-encode with GD (strip EXIF)
        I->>FS: Write file with random name
        I-->>C: file path, mime, width, height
    end
    C->>DB: BEGIN
    C->>T: insert(board, user, title, body)
    T->>DB: INSERT INTO threads
    DB-->>T: thread id
    C->>A: insert(attachments for thread id)
    A->>DB: INSERT INTO attachments
    C->>DB: COMMIT
    C-->>B: 302 redirect to /threads/{id}
```

If any step before COMMIT fails, the controller rolls back the transaction and deletes the files written in this request.

### 6.2 Liking a Reply

```mermaid
sequenceDiagram
    actor U as User
    participant B as Browser (JS)
    participant C as ReplyController
    participant M as ReplyModel
    participant DB as PostgreSQL

    U->>B: Clicks like button
    B->>C: fetch POST /replies/{id}/like (JSON, CSRF token)
    C->>C: Check login, CSRF, not own reply
    C->>M: like(reply_id, user_id)
    M->>DB: INSERT INTO reply_likes ON CONFLICT DO NOTHING
    M->>DB: SELECT count(*) FROM reply_likes WHERE reply_id = ?
    DB-->>M: count
    M-->>C: count
    C-->>B: 200 JSON {liked: true, count: n}
    B->>U: Updates button and count without reload
```

Unliking works the same way with `POST /replies/{id}/unlike`, which deletes the row and returns `{liked: false, count: n}`. The browser chooses the endpoint from the button's current state.

### 6.3 Reporting and Resolving Content

```mermaid
sequenceDiagram
    actor U as User
    actor Mod as Moderator
    participant R as ReportController
    participant Mo as ModerationController
    participant RM as ReportModel
    participant CM as ReplyModel
    participant DB as PostgreSQL

    U->>R: POST /replies/{id}/report (reason)
    R->>RM: exists open report by user for reply?
    RM->>DB: SELECT ... FROM reports
    DB-->>RM: none
    R->>RM: create(reporter, reply, reason, open)
    RM->>DB: INSERT INTO reports
    R-->>U: Report sent

    Mod->>Mo: GET /moderation/reports
    Mo->>RM: list(open, in_review)
    RM->>DB: SELECT ...
    Mo-->>Mod: Queue

    Mod->>Mo: POST /moderation/reports/{id}/resolve
    Mo->>CM: remove(reply, removed_by = moderator)
    CM->>DB: UPDATE replies SET deleted_at, removed_by
    Mo->>RM: set status resolved, handled_by, resolved_at
    RM->>DB: UPDATE reports
    Mo-->>Mod: Queue updated
```

### 6.4 Request Lifecycle

```mermaid
flowchart TD
    A["Request arrives at public/index.php"] --> B{"Route found?"}
    B -- No --> N["404 page"]
    B -- Yes --> C{"Route requires login?"}
    C -- Yes --> D{"Logged in and not banned?"}
    D -- No --> L["Redirect to /login"]
    D -- Yes --> E{"Role allowed for action?"}
    C -- No --> E
    E -- No --> F["403 page"]
    E -- Yes --> G{"State-changing request?"}
    G -- Yes --> H{"CSRF token valid?"}
    H -- No --> F
    H -- Yes --> I["Controller runs"]
    G -- No --> I
    I --> J["Model queries PostgreSQL with PDO"]
    J --> K{"Request type"}
    K -- HTML page --> M["View renders escaped HTML"]
    K -- Like or AJAX --> P["JSON response"]
```

### 6.5 Image Validation Pipeline

```mermaid
flowchart TD
    S["Files received"] --> Q{"Number of files at most 3?"}
    Q -- No --> R1["Reject post: too many images"]
    Q -- Yes --> Z{"Each file at most 5 MB?"}
    Z -- No --> R2["Reject post: file too large"]
    Z -- Yes --> F{"finfo MIME is JPEG, PNG, or WebP?"}
    F -- No --> R3["Reject post: unsupported type"]
    F -- Yes --> G{"GD can decode the image?"}
    G -- No --> R4["Reject post: corrupt image"]
    G -- Yes --> E["Re-encode with GD, strip metadata"]
    E --> W["Write with random name outside public/"]
    W --> DB["Insert attachment rows in transaction"]
    DB --> OK["Post saved"]
    R1 --> CL["Delete files written so far"]
    R2 --> CL
    R3 --> CL
    R4 --> CL
```

---

## 7. User Stories

User stories are written from the point of view of the actor. Each story has acceptance criteria. Stories are grouped by owner. The owner is responsible for the code, tests, and demo of that story. A story that touches both owners (for example, creating a thread with images) is listed under its main owner, with the other owner named in the notes.

### 7.1 Mladen Stanimirovic

**US-01 Browse boards (Mladen, UC-01)**

As a guest, I want to see a list of boards, so that I can find the topic I care about.

Acceptance criteria:
- The home page lists all boards in the order set by `position`.
- Each board shows its name and description.
- A locked board is shown with a "locked" label.

**US-02 Register (Mladen, UC-03)**

As a new farmer, I want to create an account, so that I can post and reply.

Acceptance criteria:
- The form asks for username, email, and password.
- Invalid input shows an error next to the field.
- A duplicate username or email shows an error.
- The password is stored hashed.
- After registration, the user is logged in.

**US-03 Log in and log out (Mladen, UC-04)**

As a registered user, I want to log in and log out, so that I can use my account safely.

Acceptance criteria:
- A correct login redirects to the page I came from.
- A wrong password shows the same generic message as a wrong username.
- After five failed attempts in 15 minutes, login is blocked for 15 minutes.
- Logout clears the session.

**US-04 Stay blocked when banned (Mladen, UC-04, UC-15)**

As an admin, I want a blocked user to be unable to log in or post, so that I can stop abuse.

Acceptance criteria:
- A banned user sees "This account is blocked" on login.
- A user who is banned while logged in is logged out on the next request.
- Banned users' existing content is still visible.

**US-05 Manage user roles (Mladen, UC-16)**

As an admin, I want to change a user's role, so that I can appoint moderators.

Acceptance criteria:
- The user list shows the role of each user.
- The admin can set the role to `user`, `moderator`, or `admin`.
- The admin cannot remove their own admin role.
- The system always keeps at least one admin.

**US-06 Block and unblock users (Mladen, UC-15)**

As an admin, I want to block and unblock users, so that I can respond to misconduct without deleting content.

Acceptance criteria:
- The admin can block and unblock from the user list.
- The admin cannot block their own account.
- Blocking does not remove the user's posts.

**US-07 Manage boards (Mladen, UC-17)**

As an admin, I want to create, edit, reorder, and lock boards, so that the forum stays organized.

Acceptance criteria:
- The admin can create a board with name, slug, description, and position.
- A slug that is already in use is rejected.
- A locked board shows no "new thread" or "reply" buttons to anyone.

**US-08 Attach images to a post (Mladen, UC-18)**

As a farmer, I want to attach photos of my plants or pests to my thread or reply, so that others can help me see the problem.

Acceptance criteria:
- I can attach up to three images.
- JPEG, PNG, and WebP are accepted. Other files are rejected with a message.
- Each image is at most 5 MB.
- Images with GPS data are shown without that data.
- If the post fails, no image is kept on the server.

**US-09 Secure uploads (Mladen, UC-18)**

As an admin, I want uploaded files to be stored safely, so that the server cannot be attacked through uploads.

Acceptance criteria:
- Files are stored outside `public/` with random names.
- The original file name is never used in a path.
- A file that is not a real image is rejected even if its extension is `.jpg`.
- Images of removed or deleted posts are not served to regular users.

### 7.2 Jovan Vidovic

**US-10 Read a thread (Jovan, UC-02)**

As a visitor, I want to read a thread with its replies, so that I can learn from other farmers.

Acceptance criteria:
- The thread page shows the opening post, its images, and the replies in time order.
- Replies are paginated, 20 per page.
- The view count increases at most once per user per day.
- Guests are counted by a hash of their IP address, not by the address itself.

**US-11 Start a thread (Jovan, UC-05, with Mladen for images)**

As a farmer, I want to start a new thread with a title and a description, so that I can ask my question.

Acceptance criteria:
- Title is 5 to 150 characters. Body is 10 to 10000 characters.
- The thread appears at the top of the board list after it is created.
- If the board is locked, the form is not shown.

**US-12 Reply to a thread (Jovan, UC-06, with Mladen for images)**

As a farmer, I want to reply to a thread, so that I can help or ask a follow-up question.

Acceptance criteria:
- Reply body is 1 to 10000 characters.
- The thread's `last_activity_at` changes after I reply.
- A locked thread shows no reply form.

**US-13 Edit my post (Jovan, UC-07)**

As an author, I want to edit my thread or reply, so that I can fix a mistake.

Acceptance criteria:
- Only the author sees the Edit button.
- The post shows "edited" with the time of the last edit.
- Removed posts cannot be edited.

**US-14 Delete my post (Jovan, UC-08)**

As an author, I want to delete my thread or reply, so that I can take it back.

Acceptance criteria:
- A confirmation dialog appears before deletion.
- After deletion, the post shows `[deleted]` and the author name is hidden.
- Replies below a deleted thread stay visible.
- The body of a deleted post is not shown publicly.

**US-15 Like a helpful reply (Jovan, UC-09)**

As a farmer, I want to like a reply that helped me, so that good answers stand out.

Acceptance criteria:
- I can like a reply once. A second click removes the like.
- I cannot like my own reply.
- The like count updates without reloading the page.
- Guests see the count but no button.

**US-16 Report a problem (Jovan, UC-10)**

As a user, I want to report spam or offensive content, so that moderators can react.

Acceptance criteria:
- I can choose a reason from the fixed list.
- I cannot report my own post.
- I cannot report the same post twice while my report is open.

**US-17 Handle reports (Jovan, UC-11, UC-14)**

As a moderator, I want a queue of reports, so that I can review the most urgent ones first.

Acceptance criteria:
- The queue shows open and in-review reports, oldest first.
- Each report shows the reason, the reporter, and the reported content.
- I can resolve a report and remove the content, or dismiss it.
- Each decision records my id and the time.

**US-18 Lock and pin threads (Jovan, UC-12, UC-13)**

As a moderator, I want to lock and pin threads, so that the board stays readable and important threads stay at the top.

Acceptance criteria:
- A locked thread accepts no replies, but can still be read.
- A pinned thread appears first in its board.
- Both actions are available only to moderators and admins.

**US-19 Remove content (Jovan, UC-14)**

As a moderator, I want to remove a post that breaks the rules, so that the forum stays safe.

Acceptance criteria:
- A removed post shows `[removed]`.
- Regular users and guests cannot see the original text.
- Moderators can see the original text and who removed it.

---

## 8. Work Breakdown and Ownership

### 8.1 Priority (MoSCoW)

- **Must have:** UC-01 to UC-08, UC-10, UC-11, UC-14, UC-15, UC-16, UC-17
- **Should have:** UC-09, UC-12, UC-18
- **Could have:** UC-13, audit log
- **Won't have in v1:** private messages, notifications, search, email verification, password reset, Serbian localization

### 8.2 Ownership Summary

| Owner | Area | Use cases | User stories |
|---|---|---|---|
| Mladen Stanimirovic | Boards, accounts, sessions, roles, blocking, image attachments, database setup for users and boards | UC-01, UC-03, UC-04, UC-15, UC-16, UC-17, UC-18 | US-01 to US-09 |
| Jovan Vidovic | Threads, replies, likes, views, reports, moderation, `[deleted]` and `[removed]` display | UC-02, UC-05 to UC-14 | US-10 to US-19 |

Shared responsibilities:

- Container setup (`compose.yml`, `compose.prod.yml`) is shared. Mladen writes the first version, Jovan reviews it.
- The base controller and the access control check (NFR-SEC-05) are written by Mladen and used by both.
- The database schema file is written by Mladen, and both review it before the first milestone.
- Testing and the final demo are shared.

### 8.3 Indicative Schedule

The schedule below is a plan, not a commitment. It should be adjusted after the first week.

```mermaid
gantt
    title Indicative schedule (adjust after week 1)
    dateFormat YYYY-MM-DD
    axisFormat %d %b

    section Setup
    Repository, Docker, PostgreSQL schema     :s1, 2026-10-12, 4d
    MVC skeleton, router, base controller      :s2, after s1, 3d

    section Mladen
    Accounts, login, sessions, CSRF            :m1, after s2, 4d
    Boards and admin user management           :m2, after m1, 4d
    Image attachments and secure serving       :m3, after m2, 4d

    section Jovan
    Threads and thread view                    :j1, after s2, 4d
    Replies, edit, delete, [deleted] display   :j2, after j1, 4d
    Likes and view counting                    :j3, after j2, 3d
    Reports, moderation queue, removal         :j4, after j3, 4d

    section Shared
    Integration, testing, documentation        :x1, after m3, 4d
    Demo preparation                           :x2, after x1, 2d
```

---

## 9. Open Issues and Future Work

### 9.1 Open Issues

- **OI-01** Whether the audit log is part of v1. It is a Could-have item. Decision to be made after the first milestone.
- **OI-02** The exact daily view rule uses the server's local date. Confirm the time zone used in production.
- **OI-03** Whether the reason list for reports needs a free-text field. Current decision: no.

### 9.2 Future Work (v2 and later)

- Serbian interface with a language switch
- Private messages between users
- Notifications for replies and likes
- Search across boards and threads
- Email verification and password reset
- Single sign-on with the platform
- Restoring removed content and a full moderation history
- Image thumbnails for faster board pages
