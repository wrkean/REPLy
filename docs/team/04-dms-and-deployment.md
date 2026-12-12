# Member 4 – Messaging & Deployment

You own the DM half of the demo loop **and** the public deployment. Get a live
URL early and keep it up for the rest of the project.

## Mission

Two developers can DM each other, send runnable snippets, run them, and share
the output into the conversation – all on a public URL that stays up.

## You own

```
src/Conversation.php     find/create conversations, list, participants
src/Message.php          send/list messages, snippet + shared output
views/dm/*               conversation list, thread, composer
public/api/messages.php  polling endpoint (JSON, auth-checked)
Dockerfile               PHP + Apache + pdo_pgsql
render.yaml / docs/deploy.md
sql/seed-demo.sql        demo accounts and posts
```

Consume Member 1's auth/CSRF helpers, Member 3's `Runner.run()`, and
`src/Database.php`. Runner integration example and deployment asset requirements: [03-runner-and-sandbox.md](03-runner-and-sandbox.md).

## Deployment

- [ ] `Dockerfile`: `php:8.3-apache`, install `libpq-dev` + `pdo_pgsql`,
      enable `mod_rewrite`, document root `/var/www/html/public`.
- [ ] Render free web service from the Dockerfile; set `DATABASE_URL`
      (session pooler), `APP_ENV=production`, `APP_URL`.
- [ ] Verify HTTPS, secure session cookie, and that `/` loads.
- [ ] Redeploy from `main` regularly so the live site never drifts.
- [ ] Keep logs accessible (Render logs + Supabase logs).

## Direct messages: data layer

- [ ] `Conversation::between($a, $b)` (create if missing),
      `Conversation::forUser($id)`, `Message::send()`, `Message::forConversation()`.
- [ ] Participants-only checks on every read/write.

## Sending and reading

- [ ] `/messages`: conversation list with the other user and last message.
- [ ] `/messages/{id}`: thread, composer (text, and snippet with language +
      code).
- [ ] Render snippet messages with a **Run** button (`Runner.run`), output
      panel, and **Share output** (only after this user ran it).
- [ ] Share output = POST that inserts a message with `shared_output`; render
      it as plain text.

## Live updates

- [ ] Polling endpoint returning messages after a given id, limited to
      participants, JSON-escaped.
- [ ] Poll every 3 s only when the tab is visible; stop when hidden.
- [ ] Optional: Supabase Realtime if it's quick; otherwise keep polling.
- [ ] Mark conversation as read? Only if time allows.

## Demo operations

- [ ] Final deploy from `main`; warm the Supabase project (free plan pauses
      after ~a week idle).
- [ ] `sql/seed-demo.sql`: two demo users, a few posts, one conversation.
- [ ] Rehearse the demo script; prepare a rollback (previous Render deploy).

## Definition of done

- [ ] A and B exchange messages in real time-ish (≤3 s polling).
- [ ] A snippet sent by A runs on B's machine when B clicks Run.
- [ ] Share output appears for both users, escaped as text.
- [ ] A third user cannot read or post in the conversation (403/404).
- [ ] The deployed URL works from a phone on mobile data.

## Deployment checklist

```sh
# Render environment
DATABASE_URL=postgresql://postgres.<ref>:...@<pooler-host>:5432/postgres?sslmode=require
APP_ENV=production
APP_URL=https://<service>.onrender.com
```

- [ ] `.env` is **not** in the image (`COPY` respects `.dockerignore`).
- [ ] Apache serves only `public/`; `.env`, `src/`, `sql/` are not reachable over HTTP.
- [ ] 404 page works, not a directory listing.
- [ ] HTTPS redirect / secure cookies.
- [ ] Free instance sleeps when idle – open the URL 10 minutes before the demo.

## Testing checklist

1. Send a message as A, read as B.
2. Send a snippet, run as B, share output, see it as A.
3. C tries `/messages/{id}` of A–B → denied.
4. Post a message with `<script>` and `"` quotes → escaped everywhere.
5. Kill the network briefly → composer shows an error, no duplicate message.
6. Redeploy → data still there, login still works.
