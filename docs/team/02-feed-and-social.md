# Member 2 – Feed & Social

You build everything people see around a snippet: posts, the feed, comments,
reactions, follows, tags, and project sharing.

## Mission

A logged-in user can post a runnable snippet or a project, browse a feed, open a
post, comment, react, follow people, filter by tag, and delete their own post.

## You own

```
src/Post.php            create/read/delete posts, feed queries
src/Comment.php         comments
src/Reaction.php        reactions
src/Follow.php          follow/unfollow, counts
views/feed/*            feed, post detail, create form
views/post/*            post card partial, comments, reactions
views/project/*         project post form/detail
```

Consume `Reply\Auth`, `csrf_field()`, `verify_csrf()`, `e()`, and
`Reply\View` from Member 1. Consume `Runner.run()` from Member 3 for the Run
button (do not write your own sandbox). Integration example and rules: [03-runner-and-sandbox.md](03-runner-and-sandbox.md).

## Posts and data layer

- [ ] `Post::createCode($userId, $body, $code, $language)` and
      `Post::createProject($userId, $title, $description, $tags, $link)`.
- [ ] Create-post form with a language select (`javascript` / `python` / `c` / `php`) and a
      `<textarea>` for code. Enforce snippet size cap (agree with Member 3,
      e.g. 20 KB) server-side.
- [ ] `Post::find($id)`, `Post::delete($id, $userId)` (owner only).
- [ ] Post card partial: author, time ago, code block, language badge, actions.

## Feed, detail, comments

- [ ] Feed: latest posts, pagination (20/page), "Following" vs "Everyone" tabs.
- [ ] Post detail page with comments, oldest first.
- [ ] Comment create/delete (author or post owner).
- [ ] Run button in the post card calling `Runner.run()`, output panel below
      the code, only shown to logged-in users.

## Social features

- [ ] Reactions 👍 🔥 🐛 💡: toggle one reaction per user per post (table has
      a composite primary key), show counts.
- [ ] Follow/unfollow button on profiles and post cards.
- [ ] Tag filter: `/tags/{tag}` using the GIN index.
- [ ] Project post rendering: title, description, tag chips, link (external,
      `rel="noopener noreferrer"`).
- [ ] Delete own post with confirmation (cascade removes comments/reactions).

## Polish and hardening

- [ ] Empty feed, deleted post, long code, and long comment layouts.
- [ ] Escape code with `e()`; never render user code as HTML.
- [ ] Timezone display (store UTC, show local) and "time ago" helper.
- [ ] N+1 query check on the feed (join author, counts).

## Definition of done

- [ ] Two accounts can post, see each other's posts, comment, react, and follow.
- [ ] A code post runs from the feed and shows output.
- [ ] Deleting a post removes its comments and reactions.
- [ ] Feed stays under ~300 ms with 100 seeded posts.

## Testing checklist

1. Post code with `</script><b>x</b>` inside → shown as text, not HTML.
2. Post as A, try to delete as B → denied.
3. React twice with the same emoji → second click toggles off.
4. Follow yourself → blocked (DB check constraint).
5. Tag filter with no results → friendly empty state.
6. 20+ posts → pagination works.
