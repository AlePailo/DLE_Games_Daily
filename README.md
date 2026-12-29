# DLE Games Daily

A daily anime/manga character guessing game in the style of Mangadle.net.
Each franchise has one secret character per day: guess it by comparing attributes
(Correct / Wrong, with Partial planned).

Built as a custom PHP MVC application, without a framework.

## Features

- Play as a guest or with an account
- Today's guest progress is merged into the account on sign-up or login
- One daily challenge per franchise, with streaks and persistent statistics
- Per-franchise and global leaderboards
- Favourite franchises, shown on the home page
- Profile with avatar, username and password changes
- Sign in with email and password, or with Google
- Email verification, password reset and "remember me"
- CSRF protection and rate limiting on sensitive endpoints

## Tech stack

- PHP 8.2+ with PHP-DI, FastRoute, PHPMailer, phpdotenv and league/oauth2-google
- MySQL / MariaDB
- Vanilla JavaScript (ES modules) and CSS

## Requirements

- PHP 8.2 or later and Composer
- MySQL or MariaDB
- Apache with `mod_rewrite` and `AllowOverride All` (e.g. XAMPP)
- An SMTP account for emails
- A Google Cloud project, only for Google login

## Setup

1. Clone the repository into your web server's document root (e.g. `htdocs` in XAMPP).
2. Install the dependencies: `composer install`
3. Create a database, then import `database/schema.sql` and `database/seed.sql`, in this order.
4. Copy `.env.example` to `.env` and fill it in. `APP_BASE_PATH` must match the folder name.
5. Open `http://localhost/DLE_Games_Daily/` (adjust to your folder name).

## Configuration

| Variable | Purpose |
|---|---|
| `APP_ENV` | `development` shows detailed errors; `production` shows only the error page |
| `APP_URL` | Scheme and host, without folder. Used for email links and the Google redirect URI |
| `APP_BASE_PATH` | Folder the app is served from (`/` for the web root), used for links and routing |
| `APP_TIMEZONE` | Timezone for PHP and the database; the daily challenge changes at midnight here |
| `CHALLENGE_AUTO_CREATE` | See [Daily challenges](#daily-challenges) |
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET` | Database connection |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | SMTP server (a Mailtrap sandbox works well for development) |
| `MAIL_FROM`, `MAIL_FROM_NAME` | Sender of verification and password reset emails |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | OAuth client used for Google login |

Never commit `.env`.

## Google login

1. In the [Google Cloud Console](https://console.cloud.google.com/), open **Google Auth Platform**.
2. Set up **Branding**, and choose **External** as the audience.
3. While the app is in testing mode, add your accounts as test users.
4. Create a client of type **Web application** with this authorized redirect URI:

       http://localhost/DLE_Games_Daily/auth/google/callback

   It must match `APP_URL` + `APP_BASE_PATH` + `auth/google/callback` exactly.
5. Copy the client ID and secret into `.env`.

How accounts are matched:

- A Google account already linked signs in to its user.
- A verified local account with the same email gets Google linked to it; the password keeps working.
- An unverified local account with the same email is taken over by the Google user, and its password is removed.
- Otherwise a new account is created with a generated username, which can be changed from the profile.

Users who signed up with Google have no password.

## Daily challenges

By default the first request of the day creates the missing challenge for each franchise,
so nothing needs to be scheduled to try the project. Creation is idempotent and safe with
simultaneous requests.

To generate them ahead of time instead, set `CHALLENGE_AUTO_CREATE=false` and run:

    php scripts/generateDailyChallenge.php --days=3

Linux/macOS (`crontab -e`), every day at 00:05:

    5 0 * * * cd /path/to/DLE_Games_Daily && php scripts/generateDailyChallenge.php --days=3 >> "$HOME/dle_challenges.log" 2>&1

Windows (Task Scheduler):

    schtasks /Create /SC DAILY /ST 00:05 /TN "DLE Daily Challenges" /TR "php C:\path\to\DLE_Games_Daily\scripts\generateDailyChallenge.php --days=3"

## Maintenance

`php scripts/rebuildUserStats.php` recomputes `user_franchise_stats` from the stored game
sessions, using the same rules as the game. It is a dry run by default; add `--apply` to write.
Back up the database first, and don't run it after deleting game sessions, since it relies
on the full history.

## Project structure

    config/      Routes, dependency injection container, rate limits
    database/    Schema and seed data
    public/      Front controller and assets (CSS, JS, images)
    scripts/     Command line tools
    src/         Application code (Controller, Service, Model, Core, ...)
    templates/   Views and reusable components

## Known limitations

- The streak counts consecutive calendar days: if a franchise is disabled for more than a day,
  users' streaks on it are reset.
- Guest sessions are never cleaned up.
- No automated tests yet (PHPUnit planned).

## Roadmap

- Friends and friends-only leaderboards
- UI restyling
- Partial matches in attribute comparison