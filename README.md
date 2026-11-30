# Event Booking Website

A small server-rendered PHP and MySQL application for browsing five seeded events, booking available places, and cancelling personal bookings.

## Requirements

- PHP 8.1 or later with `PDO` and the `pdo_mysql` extension.
- MySQL 8.0.16 or later, or MariaDB 10.2.1 or later, using InnoDB.
- A database account with `SELECT`, `INSERT`, and `DELETE` access to `php_assignment`.

## Local setup

1. Import the schema and demonstration data using an administrative MySQL/MariaDB account:

   ```sh
   mariadb -u root -p < database.sql
   ```

2. Create a restricted application account (replace the example password with a unique local value):

   ```sql
   CREATE USER 'event_app'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-unique-password';
   GRANT SELECT, INSERT, DELETE ON php_assignment.* TO 'event_app'@'127.0.0.1';
   ```

3. Set connection variables in the environment inherited by PHP. Do not put production credentials in versioned files:

   ```sh
   export DB_HOST=127.0.0.1
   export DB_PORT=3306
   export DB_NAME=php_assignment
   export DB_USER=event_app
   export DB_PASSWORD='replace-with-a-unique-password'
   ```

   `DB_PASSWORD` must be set, but may be an empty string for a deliberately configured local account.

4. For local development only, start PHP’s built-in server from this directory:

   ```sh
   php -S 127.0.0.1:8000
   ```

   Open `http://127.0.0.1:8000/`. Do not expose PHP’s built-in server to the public internet.

## Demonstration account

Use this seeded account to sign in:

- Username: `allan`
- Password: `allan123`

The password is stored as a PHP password hash in `database.sql`. This simple demonstration password is not suitable for a public deployment.

## Deployment and security

Use HTTPS and a maintained PHP/MySQL host. Configure the web server to expose the PHP application pages, while keeping the SQL export, this README, the report, and repository metadata outside the public document root. Set `DB_*` variables in the server’s protected environment and use a database account limited to the permissions the application needs. The application uses prepared statements, session cookies marked HttpOnly and SameSite, regenerated session IDs after login, CSRF tokens on state-changing requests, and escaped HTML output.

See [`3602723 Event Booking Website PHP.pdf`](3602723 Event Booking Website PHP.pdf) for the use case, architecture and data diagrams, implementation notes, test evidence, and personal-data discussion.
