# Forum

A discussion forum for farmers. Users browse boards such as plant diseases, pests, livestock, and equipment, start threads with questions, attach photos of crops or pests, and get answers from other farmers. Guests can read everything. Moderators keep discussions clean, and admins manage users and boards.

This forum is part of the bigger platform. It is developed as a separate application with its own database, in the GitHub organization.

The application is written in PHP with the MVC pattern and no third-party libraries. It uses PostgreSQL for data and plain HTML, CSS, and JavaScript for the frontend. The interface is in English in version 1. Serbian support is planned for version 2.

The full requirements, use cases, user stories, and diagrams are in [docs/SRS.md](docs/SRS.md).

## Requirements

- Docker (or any alternative) and Docker Compose
- PHP 8.2 or newer with the `pdo_pgsql`, `fileinfo`, `gd`, `mbstring`, and `session` extensions (only needed when running PHP outside Docker)

## Running the Project

Copy the example environment file first:

```bash
cp .env.example .env
```

Development (PostgreSQL only, PHP runs locally):

```bash
docker compose up -d              # start PostgreSQL
php bin/migrate.php               # create the tables
php bin/seed.php                  # load demo data (development only)
php -S localhost:8000 -t public   # start the app
```

Open http://localhost:8000 in the browser.

The seed creates demo accounts for every role. All of them use the password `Password123!`, for example:

| Username | Role |
|---|---|
| `admin_harvest` | admin |
| `mod_sarah_olsen` | moderator |
| `nodtill32` | user |

Production (PostgreSQL and the PHP application with Apache):

```bash
docker compose -f compose.prod.yml up -d --build
```

Migrations run automatically before the app starts. The application is then available on port 80 (`APP_PORT` in `.env`). Production must be served over HTTPS in front of this container. Set a real `VIEW_SALT` and `DB_PASSWORD` in `.env` before the first start.

To stop the containers:

```bash
docker compose down
```

Add `-f compose.prod.yml` to stop the production stack.

## Database Containers

- `compose.yml` (development) starts one container, `postgres`, with PostgreSQL 18. Data is kept in a named Docker volume so it survives restarts.
- `compose.prod.yml` (production) starts `postgres` with the same image and a persistent volume, a one-time `migrate` container that applies the migrations, and `app` with PHP and Apache built from the `Containerfile`. The app starts only after the migrations succeed. Uploaded images are kept in their own volume.

Database credentials are read from the `.env` file. Do not commit `.env`.

## Folder Structure

```
forum/
├── public/              Web root. Only this folder is exposed by Apache.
│   ├── index.php        Front controller and list of all routes
│   ├── .htaccess        Sends every non-file request to index.php
│   ├── css/             Stylesheets
│   └── js/app.js        JavaScript for likes (fetch)
├── src/
│   ├── bootstrap.php    Autoloader, .env, session, CSRF token
│   ├── core/            Router, base controller and model, database, helpers
│   ├── controllers/     Handle requests, check access, call models, choose views
│   ├── models/          Database access with PDO prepared statements
│   ├── services/        ImageService: validates and re-encodes uploads
│   └── views/           HTML templates (escaped output only)
├── db/
│   ├── migrations/      Schema, applied in order by bin/migrate.php
│   └── seeds/           Demo data for development
├── bin/                 migrate.php and seed.php
├── docs/
│   └── SRS.md           Software Requirements Specification
├── uploads/             Uploaded images (created at runtime, not in Git)
├── compose.yml          Development stack (PostgreSQL)
├── compose.prod.yml     Production stack (PostgreSQL, migrations, PHP with Apache)
├── Containerfile        PHP and Apache image for production
├── .env.example         Example environment variables
└── README.md
```

Uploaded images are stored in `uploads/`, which is outside `public/`. They are served only through a controller that checks access rules.

## Team

- Mladen Stanimirovic (2024270810)
- Jovan Vidovic (2024270139)
