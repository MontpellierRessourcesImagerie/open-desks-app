# Open-desks booking application

- This application allows users to book an appointment to the open-desk sessions proposed by MRI-CIA.
- It offers a user-friendly interface, working on desktop and mobile, referencing the incoming dates.
- Users can provide their contact information as well as a description of their problem and a few images.
- The data provided by the users can only be seen by connected engineers.
- Anybody can request the creation of an account, but the request has to be approved before the new account can be used.

---

## Requirements

- PHP 8.0 or later, with the `pdo_mysql` extension (no other extension needed).
- MariaDB 10.2 or later (the migration script uses MariaDB's `ADD COLUMN IF NOT EXISTS`).
- HTTPS on the server: the connection cookie of the control panel is only sent over HTTPS (browsers make an exception for `localhost`, see "Test locally").

## Install the application (new server)

1. Create the database and its user (replace the password):
```sql
CREATE DATABASE IF NOT EXISTS mri_cia_open_desks CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'mri_cia_open_desks'@'localhost' IDENTIFIED BY 'the-password';
GRANT ALL PRIVILEGES ON mri_cia_open_desks.* TO 'mri_cia_open_desks'@'localhost';
```
2. Create the tables (update the database's name at the top of the file if it is not `mri_cia_open_desks`):
```bash
sudo mariadb < od-reset-tables.sql
```
3. Update `db-config.php` with the database's name, user and password.
4. Copy the application's files to the server's folder (see "Files to deploy").
5. Go right away on the `signup.php` page and create an account: the first account is accepted automatically, the next ones must be accepted from the control panel.

⚠️ `od-reset-tables.sql` deletes all the tables before creating them: never run it on a database containing real data.

## Files to deploy

- Everything except the development files: `README.md`, `od-reset-tables.sql`, `od-migrate-v2.sql`, `od-demo-data.sql` and the `.git` folder.
- When updating, don't overwrite the server's `db-config.php` (it contains the real password).
- Example with `rsync` (adapt the destination):
```bash
rsync -av --exclude='.git' --exclude='*.sql' --exclude='README.md' --exclude='db-config.php' ./ user@server:/var/www/open-desks/
```

## Booking

- Anybody (no connection required) can book an appointment for a session from the main page (`index.php`).
- This page can be reached from anybody with the URL, it doesn't require authentication.
- The page provides a short description of what open-desks are, and what they consist in.
- Then, a carousel is present, containing all the upcoming sessions. Passed sessions are not shown to the users. Sessions where a statistician will be present carry a 📊 badge, and it is also written next to the date, duration and location of the selected session.
- The last part is a form allowing the user to book an appointment for a session. Time slots last 1 hour, and a slot can't be booked anymore once it has as many appointments as there are engineers.
- There is the possibility to provide a link to some images (any kind of link or path is accepted), or to come with an external drive. If a user doesn't provide a link to some data, he will have to check the "USB drive" checkbox (a popup then explains that sending the images beforehand saves time).
- Users can request the presence of a microscopist and/or a statistician.
- If a user doesn't check the "I'm on the Route de Mende campus", the website to get a QR-code is opened in a new tab when the form is submitted, and a warning is shown on the confirmation page.
- After booking, a cancellation link is given. Canceling frees the time slot, and the user can book the same session again later.
- A footer is present containing useful links (GitHub, GitLab, MRI website, project form, QR-codes website, and the control-panel).

## Control-panel

- A link to this page is present in the footer of the main page.
- Only authentified engineers can reach this page.
    - To create an account, go to the "sign up" page, and choose a username and a password. Then, you need to wait for a person with a valid account to validate your request.
    - Once your request was accepted, you can go back to the "connect" page.
    - A connection is only valid for hours, and only one device can be connected at a time.
- From the header, you can download a CSV file containing a summary of all the appointments present in the database. It is also where you can log-out.
- The first block contains all the sessions, in a scrollable list (most distant date first). If you click on any of them, you will see the list of appointments in the block below.
    - Each session can be edited (date, location, number of engineers). Changing the date moves its appointments to the new date.
    - The "Statistician" checkbox indicates whether a statistician will be present, and can be toggled directly from the list.
- In each appointment's block:
    - "Confirm presence" stores the username of the engineer who confirmed it, displayed below "Was present!".
    - Clicking on the number of appointments of the user (`(x3)` or `(🌟)`) opens the history of this user in a new tab.
    - The index of the Redmine ticket associated with the visit can be filled (saved automatically). The Redmine icon opens the ticket.
- The "Announcement" block sets a message displayed at the top of the main page ("Remove" hides it).
- The "Locations" block allows to add "locations", which are where a session can take place. It should consist in the name of the room, followed by the building's name.
- The "New session" block allows to add new sessions that will be proposed to the users (with or without a statistician). The page isn't reloaded: the session appears directly in the list.
- Eventually, the last block allows to manage "connected engineers". You can "revoke" an access (== prevent access but not delete the account) or delete it. You can't delete your own account.

## SQL Tables

- The tables are available in the `od-reset-tables.sql` file.
- An exemple of data-base configuration file is present in `db-config.php`.

## Update an existing server

1. **Back up the database** before anything else:
```bash
mysqldump -u mri_cia_open_desks -p mri_cia_open_desks > backup-$(date +%F).sql
```
2. If the database was created before the cancellation feature, run first these commands (only once):
```sql
ALTER TABLE appointments ADD COLUMN has_come BOOLEAN NOT NULL DEFAULT FALSE;
UPDATE appointments SET has_come = TRUE;
ALTER TABLE appointments ADD COLUMN cancel_id VARCHAR(6) NOT NULL;
ALTER TABLE appointments ADD COLUMN canceled BOOLEAN NOT NULL DEFAULT FALSE;
```
3. If the database was created before the "statistician / Redmine / validated by" update, run `od-migrate-v2.sql` (update the database's name at the top of the file if needed):
```bash
mysql -u mri_cia_open_desks -p < od-migrate-v2.sql
```
   - It only adds columns: the existing data is kept, and it can safely be run twice.
   - Presences confirmed before the update get `unknown` as validator.
   - Appointments booked with the former 30 min slots (ex: 14:30) are kept, and counted in the 1h slot containing them.
4. Copy the new files (see "Files to deploy"), without overwriting `db-config.php`.
5. Check that the main page, the booking and the control panel work (see the checklist in "Test locally").

## Test locally

1. Install PHP and MariaDB:
```bash
sudo apt install php-cli php-mysql mariadb-server
```
2. Create the database, its user and the tables, with the password written in `db-config.php`:
```bash
PASS=$(php -r 'include "db-config.php"; echo $_CONFIG_DB["password"];')
sudo mariadb -e "CREATE DATABASE IF NOT EXISTS mri_cia_open_desks CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'mri_cia_open_desks'@'localhost' IDENTIFIED BY '$PASS';
GRANT ALL PRIVILEGES ON mri_cia_open_desks.* TO 'mri_cia_open_desks'@'localhost';"
sudo mariadb < od-reset-tables.sql
```
3. Start PHP's development server from the project's folder:
```bash
php -S localhost:8000
```
4. Open http://localhost:8000/signup.php and create the first account (accepted automatically).
5. To see the site with content, fill the database with fake data (past and upcoming sessions, appointments, canceled bookings, confirmed visits, Redmine tickets...). The engineers' accounts are kept, everything else is replaced:
```bash
sudo mariadb < od-demo-data.sql
```
6. To test the migration, load an old schema (ex: `git show <old-commit>:od-reset-tables.sql`) in a separate database, run `od-migrate-v2.sql` on it, and check the data.

Checklist of what to verify:
- **Main page**: the carousel shows the upcoming sessions (📊 badge when a statistician is present), full time slots are disabled, the USB popup appears, the QR-code website opens when "Route de Mende campus" is not checked.
- **Booking**: the confirmation page gives a cancellation link; the cancellation frees the slot and the same session can be booked again.
- **Control panel**: sessions list (scroll, edit, statistician checkbox), "Confirm presence" (validator shown, same session stays selected), Redmine ticket, user history (click on `(xN)`), announcement (update / remove / update again), engineers (own account can't be deleted), CSV download.
- **Mobile**: the same pages with a narrow window (or the browser's responsive mode).
