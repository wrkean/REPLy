-- REPLy schema for Supabase Postgres
-- Apply with: psql "$DATABASE_URL" -f sql/schema.sql
--
-- Row Level Security is intentionally not enabled: PHP connects as the
-- postgres role and all database access happens server-side. If you ever
-- expose the Data API to the browser, add RLS policies first.

begin;

-- ---------------------------------------------------------------------------
-- Users (auth is handled by PHP; passwords are hashed with password_hash())
-- ---------------------------------------------------------------------------
create table if not exists users (
    id            uuid primary key default gen_random_uuid(),
    username      text not null unique check (username ~ '^[A-Za-z0-9_]{3,30}$'),
    email         text not null unique,
    password_hash text not null,
    bio           text not null default '',
    avatar_url    text,
    created_at    timestamptz not null default now()
);

-- Login and profile URLs treat usernames and emails case-insensitively.
create unique index if not exists users_username_lower_idx on users (lower(username));
create unique index if not exists users_email_lower_idx on users (lower(email));

-- ---------------------------------------------------------------------------
-- Posts: runnable code snippets, text posts, or shared projects
-- ---------------------------------------------------------------------------
create table if not exists posts (
    id          uuid primary key default gen_random_uuid(),
    user_id     uuid not null references users (id) on delete cascade,
    kind        text not null default 'code' check (kind in ('code', 'text', 'project')),
    body        text not null default '',
    code        text,
    language    text check (language in ('javascript', 'python', 'c', 'php')),
    title       text,
    description text,
    tags        text[] not null default '{}',
    link        text,
    created_at  timestamptz not null default now(),
    check (
        (kind = 'code' and code is not null and language is not null)
        or (kind = 'text' and body <> '')
        or (kind = 'project' and title is not null and link is not null)
    )
);

-- Older databases were created before 'text' was a post kind. Re-running this
-- file brings their constraints in line with fresh installs.
alter table posts drop constraint if exists posts_kind_check;
alter table posts add constraint posts_kind_check
    check (kind in ('code', 'text', 'project'));
alter table posts drop constraint if exists posts_check;
alter table posts add constraint posts_check check (
    (kind = 'code' and code is not null and language is not null)
    or (kind = 'text' and body <> '')
    or (kind = 'project' and title is not null and link is not null)
);

create index if not exists posts_created_idx on posts (created_at desc);
create index if not exists posts_user_idx on posts (user_id, created_at desc);
create index if not exists posts_tags_idx on posts using gin (tags);

-- ---------------------------------------------------------------------------
-- Comments
-- ---------------------------------------------------------------------------
create table if not exists comments (
    id         uuid primary key default gen_random_uuid(),
    post_id    uuid not null references posts (id) on delete cascade,
    user_id    uuid not null references users (id) on delete cascade,
    body       text not null,
    created_at timestamptz not null default now()
);

create index if not exists comments_post_idx on comments (post_id, created_at);

-- ---------------------------------------------------------------------------
-- Reactions: one per user per post
-- ---------------------------------------------------------------------------
create table if not exists reactions (
    post_id    uuid not null references posts (id) on delete cascade,
    user_id    uuid not null references users (id) on delete cascade,
    emoji      text not null check (emoji in ('👍', '🔥', '🐛', '💡')),
    created_at timestamptz not null default now(),
    primary key (post_id, user_id)
);

-- ---------------------------------------------------------------------------
-- Follows
-- ---------------------------------------------------------------------------
create table if not exists follows (
    follower_id uuid not null references users (id) on delete cascade,
    followee_id uuid not null references users (id) on delete cascade,
    created_at  timestamptz not null default now(),
    primary key (follower_id, followee_id),
    check (follower_id <> followee_id)
);

create index if not exists follows_followee_idx on follows (followee_id);

-- ---------------------------------------------------------------------------
-- Direct messages
-- ---------------------------------------------------------------------------
create table if not exists conversations (
    id         uuid primary key default gen_random_uuid(),
    created_at timestamptz not null default now()
);

create table if not exists conversation_participants (
    conversation_id uuid not null references conversations (id) on delete cascade,
    user_id         uuid not null references users (id) on delete cascade,
    primary key (conversation_id, user_id)
);

create index if not exists conversation_participants_user_idx
    on conversation_participants (user_id);

create table if not exists messages (
    id               uuid primary key default gen_random_uuid(),
    conversation_id  uuid not null references conversations (id) on delete cascade,
    sender_id        uuid not null references users (id) on delete cascade,
    body             text not null default '',
    snippet_code     text,
    snippet_language text check (snippet_language in ('javascript', 'python', 'c', 'php')),
    shared_output    text,
    created_at       timestamptz not null default now(),
    check (snippet_code is null or snippet_language is not null)
);

create index if not exists messages_conversation_idx
    on messages (conversation_id, created_at);

commit;
