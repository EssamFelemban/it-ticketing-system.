# GitHub and PHP/MySQL deployment

## Important architecture note
GitHub stores and versions this project. GitHub Pages cannot execute PHP or host MySQL. Deploy the application to a PHP/MySQL hosting provider (for example, a cPanel host) and use GitHub as the source repository.

## 1. Create a GitHub repository
1. Sign in to GitHub and choose **New repository**.
2. Name it `it-ticketing-system`.
3. Choose **Private** for an internal/company ticketing application.
4. Do not initialize it with a README, `.gitignore`, or license because this project already contains its files.
5. Create the repository.

## 2. Upload this project
From the extracted project directory, run:

```bash
git init
git add .
git status
git commit -m "Initial IT Ticketing System"
git branch -M main
git remote add origin https://github.com/YOUR-USERNAME/it-ticketing-system.git
git push -u origin main
```

Replace `YOUR-USERNAME` with your GitHub username. Before committing, check `git status` and confirm `.env` is not listed. `.gitignore` excludes it, but never rely on that alone when reviewing a repository.

## 3. Prepare PHP/MySQL hosting
Choose a host that supports:
- PHP 8.1 or newer
- MySQL 8.x or MariaDB 10.5+
- PHP extensions `pdo_mysql` and `mbstring`
- Apache `.htaccess` / `mod_rewrite` (or equivalent routing configuration)
- HTTPS
- Composer, or a way to upload Composer's `vendor/` directory

For a typical cPanel host:
1. Create a MySQL database and a dedicated database user; grant that user privileges on this database.
2. Import `schema.sql` using phpMyAdmin.
3. Keep application files outside the public web root where possible. Configure the site's document root to the project's `public/` directory. Do not expose `.env`, `src/`, `scripts/`, or SQL files through the web server.
4. Deploy the project files from GitHub using cPanel Git Version Control, or upload the repository contents using the host's file manager/SFTP.
5. From the project root, run `composer install --no-dev --optimize-autoloader`. If the host has no Composer, run it locally and upload the generated `vendor/` directory.
6. Create a `.env` file in the project root (beside `schema.sql`) using `.env.example` as a template. Fill in the actual production database credentials. Set `APP_ENV=production` only when HTTPS is enabled.
7. Set `APP_URL` to the actual HTTPS website address. Configure SMTP only if email notifications are needed.
8. Open the site, register an initial account, then run `php scripts/create-admin.php admin@example.com` from the project root, replacing the email with the registered account's email.

## 4. Production checks
- Confirm HTTPS works and cookies are secure.
- Confirm `.env` cannot be downloaded and is not in GitHub history.
- Confirm the database user is not a shared/root account and has only the required database privileges.
- Test registration/login, ticket creation, assignment, status changes, activity logs, and email (if configured).
- Configure automatic database backups and keep PHP, MySQL, and dependencies updated.
- Do not use real employee data until the hosting, access controls, backups, and company approval have been reviewed.

## 5. Updating the live site
Commit and push code changes to GitHub, then pull/deploy them on the hosting server. Database schema changes must be applied separately using the relevant SQL migration. Back up the database before applying migrations.

## Important
Do not commit `.env`, production passwords, SMTP credentials, API secrets, database dumps containing real data, or employee information. If a secret was ever committed, removing the file in a later commit is not enough: rotate the exposed credential and clean repository history as appropriate.
