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

## Getting started

Requires PHP 8.3+ with `pdo_pgsql`, Composer, Git, and Postgres (local or Supabase).

1. **Install dependencies**

   ```sh
   composer install
   ```

2. **Configure the environment**

   ```sh
   cp .env.example .env
   ```

   Then edit `.env`:

   - **Local Postgres:**
     ```
     APP_ENV=local
     APP_URL=http://localhost:8080
     DATABASE_URL=postgresql://YOUR_USER@localhost/reply_dev
     ```
   - **Supabase:** use the session-pooler URI and `APP_ENV=production`
     (a remote `DATABASE_URL` is refused in any other environment).

3. **Create the database**

   ```sh
   createdb reply_dev
   psql reply_dev -f sql/schema.sql
   ```

   Against Supabase: `psql "$DATABASE_URL" -f sql/schema.sql`.

4. **Run the app**

   ```sh
   php -S localhost:8080 -t public public/index.php
   ```

   Open http://localhost:8080.

5. **Test database (optional)**

   ```sh
   createdb reply_test
   psql reply_test -f sql/schema.sql
   # set TEST_DATABASE_URL in .env, then:
   vendor/bin/phpunit
   ```

Use the connection from PHP:

```php
require __DIR__ . '/src/bootstrap.php';

$pdo = Reply\Database::connection();
```

`.env` is git-ignored. Never commit real credentials.

## Contributing

```sh
git checkout -b feat/<your-module>
# ... edits ...
git add -p
git commit -m "..."
git push -u origin feat/<your-module>
```

Open a pull request and have another member review it. Don't push to `main`,
and don't edit another member's module. See `AGENTS.md` and your guide in
`docs/team/`.

## Docs

- [docs/SPEC.md](docs/SPEC.md) – scope, data model, and flows
- [docs/team/README.md](docs/team/README.md) – team plan, ownership, timeline
- [docs/team/01-auth-and-profiles.md](docs/team/01-auth-and-profiles.md) – Member 1
- [docs/team/02-feed-and-social.md](docs/team/02-feed-and-social.md) – Member 2
- [docs/team/03-runner-and-sandbox.md](docs/team/03-runner-and-sandbox.md) – Member 3
- [docs/team/04-dms-and-deployment.md](docs/team/04-dms-and-deployment.md) – Member 4
