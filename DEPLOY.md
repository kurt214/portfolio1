# Deploying to InfinityFree

1. **Upload files** — copy the repo contents into the `htdocs` root of your
   InfinityFree account (so the domain root contains `public/`, `includes/`,
   `assets/`, `database/`). Paths auto-detect the docroot, so no URL edits are needed.

2. **Create the MySQL database** in the InfinityFree control panel, then import:
   `database/schema.sql` → `client_tables.sql` → `notifications.sql` →
   `artwork_likes.sql` → `testimonials.sql` → `fix_users_role.sql`.

3. **Edit `includes/config.php`** — set `DB_HOST` (e.g. `sqlXXX.infinityfree.com`),
   `DB_NAME` (e.g. `if0_12345_portfolio1`), `DB_USER`, `DB_PASS`.

4. **Create `includes/admin_credentials.json`** (not committed — it's git-ignored):
   ```json
   {"email": "you@example.com", "hash": "<bcrypt hash>"}
   ```
   Generate the hash locally with:
   `php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_DEFAULT);"`

5. **Upload the image folders** (`assets/images/artworks/`, `avatars/`) since
   uploads are git-ignored.

Notes:
- `session_write_close()` before redirects is recommended if you ever see
  "session data not written" warnings on slow hosts.
- `mail()` and remote HTTP calls are restricted on InfinityFree; this project
  uses neither.
