# IT Ticketing System — PHP + MySQL

This is the PHP version of the Node.js + Express + MySQL IT Ticketing System. The frontend (`public/index.html`) is unchanged. The backend keeps the same `/api` endpoints, JSON responses, roles, and rules, so the existing dashboard works as before.

## Requirements
- PHP 8.1 or newer, with the extensions `pdo_mysql` and `mbstring` enabled
- MySQL 8.x or MariaDB 10.5+ (XAMPP with MariaDB works)

## 1. Create the database
Run all statements in `schema.sql` (phpMyAdmin, MySQL Workbench, or `mysql -u root -p < schema.sql`). This is the same schema as the Node version.

## 2. Configure
1. Copy `.env.example` to `.env`.
2. Set `DB_USER`, `DB_PASSWORD`, and `DB_NAME` to match your MySQL account.
3. Set `APP_ENV=production` only when serving over HTTPS. It enables the secure-cookie flag.

## Email notifications (optional)

The app can email the ticket requester and IT Support when a ticket is created. When a ticket status, priority, or assignment changes, it notifies the requester and the assigned IT agent (or the IT team if the ticket is unassigned). Email delivery is optional: tickets continue to save if SMTP is unavailable.

1. Install the mail library from the project root:

   ```bash
   composer install
   ```

   This installs PHPMailer. If Composer is not installed, install Composer for Windows and run it from the project folder.
2. Open the project root `.env` file and add/configure the SMTP settings shown in `.env.example`. Do not put SMTP credentials in `public/` or commit `.env` to GitHub.
3. Ask your email provider or company IT team for the SMTP host, port, encryption, username, password, and permitted sender address. The app does not assume a provider. Common settings are port 587 with STARTTLS or port 465 with SSL, but use the values supplied by your provider.
4. Optionally set `IT_NOTIFY_EMAILS=it1@company.com,it2@company.com`. If this is blank, all active users with the Support or Admin role are notified.
5. Optionally set `APP_URL` to the address employees use to open the app. This link is included in notification emails.
6. Send a test email from the project root:

   ```bash
   php scripts/test-email.php your-email@example.com
   ```

   On XAMPP Windows, if `php` is not in PATH, use the full path to XAMPP's `php.exe`.

Example `.env` values (replace with real provider details; these are not working credentials):

```dotenv
SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_AUTH=true
SMTP_USERNAME=your-mailbox@example.com
SMTP_PASSWORD=your-smtp-password
SMTP_FROM_EMAIL=your-mailbox@example.com
SMTP_FROM_NAME=IT Service Desk
IT_NOTIFY_EMAILS=
APP_URL=http://localhost/itsm-php-mysql/public/
```

**Important:** `localhost` is only reachable from the same computer. If other employees will use the system, set `APP_URL` to the internal server address (for example, the approved company hostname/IP). Your local PC/server must be allowed to connect to the SMTP service. Microsoft 365 and company mail servers may restrict SMTP AUTH or relay; ask the mail administrator to approve the method before using it.

## 3. Run

**Option A — built-in PHP server (development):**

```bash
php -S localhost:3000 -t public public/index.php
```

Then open **http://localhost:3000**.

**Option B — Apache / XAMPP / AMPPS:** either point the virtual host's `DocumentRoot` at the `public/` folder, or place the project in a sub-folder of the web root (see the AMPPS section below). The app detects its own URL prefix, so both work. `public/.htaccess` routes all requests to `index.php` (requires `mod_rewrite` and `AllowOverride All`).

**Pages:** `/login` and `/register` are the Log in and Register pages. They are linked from the menu bar. Guests are always sent to `/login`, and after signing in they go to the dashboard.

## AMPPS (Windows / macOS)
1. Start **Apache** and **MySQL** in the AMPPS control panel. In the PHP section, select **PHP 8.1 or newer**. Confirm that `pdo_mysql` and `mbstring` are enabled.
2. Copy the whole project folder into AMPPS's web root, for example `C:\Program Files\Ampps\www\itsm-php-mysql\` on Windows or `/Applications/AMPPS/www/itsm-php-mysql/` on macOS.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`, sign in as `root` (use the MySQL password shown in AMPPS), and import `schema.sql`.
4. In the project folder, copy `.env.example` to `.env`. Set `DB_PASSWORD` to the MySQL root password shown in AMPPS and keep `DB_NAME=itsm_ticketing`.
5. Open **http://localhost/itsm-php-mysql/public/**. You will be redirected to the Log in page. Use **Register** in the menu bar to create an account.
6. To create an administrator, run `php scripts/create-admin.php admin@company.com` from the project folder with AMPPS's PHP (or use the SQL command in section 4 above).

If `/login` returns 404 instead of the page, check that `mod_rewrite` is enabled in AMPPS and that Apache allows `.htaccess` overrides for the web root.

### Troubleshooting
- **"Server error: Access denied for user 'root'..."** — `DB_PASSWORD` in `.env` does not match the MySQL root password in AMPPS. Fix it, then try again.
- **"Access denied ... (using password: NO)"** — PHP read an empty `DB_PASSWORD`. Make sure `.env` is in the project root (next to `schema.sql`, not inside `public/`), that it is named exactly `.env` (on Windows, enable "File name extensions" so it is not `.env.txt`), and that the line reads `DB_PASSWORD=mysql` with the real password.
- **"The .env file was not found"** — copy `.env.example` to `.env` in the project folder.
- **"Server error: ... Unknown database 'itsm_ticketing'"** — `schema.sql` was not imported. Import it in phpMyAdmin.
- **"Request failed (HTTP 500)"** — the server did not return a message. Check that `.env` exists in the project folder and that MySQL is running. The details are in AMPPS's Apache error log.
- **"Invalid email or password."** — the server works, but no account matches. Click **Register** in the menu bar first.
- In production (`APP_ENV=production`), the detailed database message is hidden.

## Reset a user's password
There is no reset-by-email feature. An administrator (or you, on the server) can set a new password from the command line:

```bash
php scripts/reset-password.php user@company.com "NewPassword123"
```

On Windows with AMPPS, use AMPPS's PHP (find `php.exe` inside `C:\Program Files\Ampps\php`, possibly in a version subfolder):

```bat
"C:\Program Files\Ampps\php\php.exe" scripts\reset-password.php user@company.com "NewPassword123"
```

## 4. Create an administrator
1. Register a normal account in the app.
2. Run (replace with the registered email):

```bash
php scripts/create-admin.php admin@company.com
```

3. Log out and log in again so the new role takes effect.

To grant IT Support instead, run this SQL:

```sql
USE itsm_ticketing;
UPDATE users SET role='support' WHERE email='support@company.com';
```

New registrations are always Employee. The API never accepts a role from the client.

## Roles
- **Employee:** create tickets, see their own tickets, edit their own open tickets, and close them.
- **IT Support, Developer, Consultant (staff roles):** see all tickets, assign tickets from the Dashboard, and update status and priority. They also see the activity log and the Administration page (ticket management). On the Administration page the **Assign to** column is visible but read-only for these roles, so they assign from the Dashboard. Each row on the Administration page has a **Comment** box; when they press **Save**, the comment is written to the activity log as a `Comment` entry.
- **Admin:** everything the staff roles can do, plus editing the **Assign to** and **Group** columns on the Administration page, changing a ticket's support group, the Support team directory (adding employee accounts), the User management table, and changing account roles through `PATCH /api/users/:id/role`.

Role values: `admin`, `employee`, `support` (shown as IT Support), `developer`, `consultant` (shown as Consultant). Staff roles are listed in `STAFF_ROLES` in `src/routes.php`.

Support groups: ERP / Applications, Cybersecurity/Network, IT Support, Consultants. The list is stored in the `support_groups` table.

**Existing database:** run `migrations/2026-12-02-roles-and-groups.sql` once. It adds the new roles and groups and moves existing tickets to the new group names. New installs get the same result from `schema.sql`.

## Project layout
```
public/index.html      Frontend (Log in / Register pages and dashboard)
public/index.php       Front controller: API routes and static page fallback
public/.htaccess       Apache rewrite rules
src/bootstrap.php      .env loading, database connection, sessions, JSON helpers
src/routes.php         All API handlers (auth, tickets, activity, users, groups)
src/mailer.php         Optional SMTP email notifications
scripts/create-admin.php
migrations/2026-12-02-roles-and-groups.sql   Upgrade script for existing databases
schema.sql
.env.example
```

## Differences from the Node version
- `package.json`, `node_modules`, and `npm` are no longer needed.
- `NODE_ENV` is now `APP_ENV`. `SESSION_SECRET` and `PORT` were removed. PHP generates its own session IDs, and the port is set on the command line.
- Sessions are stored by PHP's default session handler (files) instead of MySQL. For multiple servers, configure a shared session store such as Redis or a database session handler.
- Passwords are hashed with bcrypt (cost 12). Hashes created by the Node version (`bcryptjs`) still verify, so existing accounts keep working.
- Request bodies are read only when sent with `Content-Type: application/json`, which matches the Node `express.json()` behavior and blocks simple cross-site form posts.

## Before production
Do not expose this development setup to the public internet. For company production use, ask IT/Infrastructure to provide HTTPS, a managed database, backups, restricted network access, a strong database password, an account approval policy, and monitoring. Consider adding CSRF tokens, rate limiting on login, email verification or password reset, and audit retention.

## GitHub and online hosting
GitHub is for source-code hosting; GitHub Pages cannot run this PHP/MySQL application. For a complete online deployment, use a PHP/MySQL host and configure its document root to the `public/` directory. See [GITHUB_DEPLOYMENT.md](GITHUB_DEPLOYMENT.md) for repository setup, hosting requirements, deployment steps, and production checks.
