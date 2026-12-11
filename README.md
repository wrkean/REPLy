# REPLy

A social app for developers where code snippets run right in the feed and in DMs.

Course project: PHP application, Supabase (Postgres) database, in-browser code execution.

## Stack

- **Backend:** plain PHP 8.3+ (PDO, no framework)
- **Database:** Supabase Postgres, connected directly over PDO (`pdo_pgsql`)
- **Frontend:** PHP-rendered pages + Bootstrap 5
- **Code runner:** in-browser sandbox for JavaScript (Web Worker), Python (Pyodide), C and PHP (WASM engines)
- **Hosting:** Render free web service (Docker)

## Repo layout

```
src/Database.php   Supabase Postgres connection (PDO)
docs/SPEC.md       Product spec and technical decisions
Handoff REPLy.md   Original project brief
```

## Setup

1. Copy the env template and fill in your Supabase connection string:

   ```sh
   cp .env.example .env
   ```

   `DATABASE_URL` is the Postgres URI from Supabase (Project Settings → Database → Connection string).

2. Use the connection from PHP:

   ```php
   require __DIR__ . '/src/Database.php';

   $pdo = Reply\Database::connection();
   ```

`.env` is git-ignored. Never commit real credentials.

## Docs

- [docs/SPEC.md](docs/SPEC.md) – scope, data model, and flows
- [docs/team/README.md](docs/team/README.md) – team plan, ownership, timeline
- [docs/team/01-auth-and-profiles.md](docs/team/01-auth-and-profiles.md) – Member 1
- [docs/team/02-feed-and-social.md](docs/team/02-feed-and-social.md) – Member 2
- [docs/team/03-runner-and-sandbox.md](docs/team/03-runner-and-sandbox.md) – Member 3
- [docs/team/04-dms-and-deployment.md](docs/team/04-dms-and-deployment.md) – Member 4
