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
docker compose up -d
php -S localhost:8000 -t public
```

Open http://localhost:8000 in the browser.

Production (PostgreSQL and the PHP application with Apache):

```bash
docker compose -f compose.prod.yml up -d --build
```

The application is then available on port 80. Production must be served over HTTPS in front of this container.

To stop the containers:

```bash
docker compose down
```

Add `-f compose.prod.yml` to stop the production stack.

## Database Containers

- `compose.yml` (development) starts one container, `postgres`, with PostgreSQL 16. Data is kept in a named Docker volume so it survives restarts.
- `compose.prod.yml` (production) starts two containers: `postgres` with the same image and a persistent volume, and `app` with PHP and Apache built from the `Dockerfile`. The app container waits until PostgreSQL is healthy.

Database credentials are read from the `.env` file. Do not commit `.env`.

## Folder Structure

```
forum/
├── public/              Web root. Only this folder is exposed by Apache.
│   ├── index.php        Front controller, entry point for all requests
│   ├── css/             Stylesheets
│   └── js/              JavaScript (likes, form helpers)
├── src/
│   ├── controllers/     Handle requests, call models, choose views
│   ├── models/          Database access with PDO and business rules
│   └── views/           HTML templates (escaped output only)
├── docs/
│   └── SRS.md           Software Requirements Specification
├── uploads/             Uploaded images (created at runtime, not in Git)
├── compose.yml          Development stack (PostgreSQL)
├── compose.prod.yml     Production stack (PostgreSQL and PHP with Apache)
├── Dockerfile           PHP and Apache image for production
├── .env.example         Example environment variables
└── README.md
```

Uploaded images are stored in `uploads/`, which is outside `public/`. They are served only through a controller that checks access rules.

## Team

- Mladen Stanimirovic (2024270810)
- Jovan Vidovic (2024270139)
