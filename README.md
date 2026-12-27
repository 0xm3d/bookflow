# Bookflow

Bookflow is an internal web application for managing a media library. It replaces a manual, notebook-based process: a manager signs in and handles the book catalog, categories, members, loans, and returns from the browser.

It was developed as a YouCode educational project, using procedural, modular PHP without a framework.

## Contents

- [Features](#features)
- [Technologies](#technologies)
- [Project structure](#project-structure)
- [Requirements](#requirements)
- [Installation and setup](#installation-and-setup)
- [Environment variables](#environment-variables)
- [Database](#database)
- [Authentication and manager account](#authentication-and-manager-account)
- [Application access](#application-access)
- [Manual testing](#manual-testing)
- [Troubleshooting](#troubleshooting)
- [Project context](#project-context)

## Features

**Authentication**

- Sign in with a username and password, and log out.
- Every management page is protected: visitors who are not signed in are redirected to the login page.

**Books**

- View the catalog and search it by title or author.
- Add, edit, and delete books.
- Assign one or more categories to each book. At least one is required.

**Categories**

- View categories with the number of books in each.
- Add, edit, and delete categories. A category assigned to a book cannot be deleted.

**Members**

- View members and search them by first name, last name, or email.
- Add, edit, and delete members.
- Set a member's status (`active` or `suspended`) when creating them. The edit form does not change the status.

**Loans**

- Create a loan for an active member and a book with at least one available copy. The due date defaults to 14 days after the current date and can be changed.
- View all loans, mark a loan as returned, or delete a loan.

**Available copies**

The number of copies stored for a book is the number *currently available*, not the total owned. The application updates it automatically:

| Action | Effect on available copies |
| --- | --- |
| Create a loan | Decreases by 1 |
| Return a loan | Increases by 1 |
| Delete a loan that has not been returned | Increases by 1 |
| Delete a loan that was already returned | No change |

## Technologies

| Technology | Use |
| --- | --- |
| PHP 8.4 with Apache (`php:8.4-apache`) | Application and web server |
| MySQL 8.4 (`mysql:8.4`) | Database |
| PDO (`pdo_mysql`) | Database access from PHP |
| HTML | Page structure |
| Tailwind CSS 4, via CDN | Styling |
| Docker and Docker Compose | Local environment |

## Project structure

```text
bookflow/
├── config/
│   └── database.php
├── database/
│   ├── bookflow_v2.sql
│   └── users.sql
├── includes/
│   └── functions.php
├── public/
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php
│   ├── add_book.php
│   ├── edit_book.php
│   ├── delete_book.php
│   ├── categories.php
│   ├── add_category.php
│   ├── edit_category.php
│   ├── delete_category.php
│   ├── add_member.php
│   ├── edit_member.php
│   ├── delete_member.php
│   ├── loans.php
│   └── add_loan.php
├── scripts/
│   ├── create_manager.php
│   └── test_functions.php
├── .gitignore
├── docker-compose.yml
├── Dockerfile
└── README.md
```

| Path | Responsibility |
| --- | --- |
| `public/` | The pages served to the browser. `dashboard.php` shows both books and members; `loans.php` handles returns and loan deletion. |
| `config/` | `database.php` creates the PDO connection from environment variables. |
| `includes/` | `functions.php` contains helpers for escaping output and validating email addresses. |
| `database/` | `bookflow_v2.sql` is the full schema with sample data. `users.sql` creates only the `users` table, which the full dump already includes. |
| `scripts/` | Command-line scripts. `create_manager.php` creates a manager account; `test_functions.php` prints a quick check of the helper functions. |
| `docker-compose.yml` | Defines the `web` and `db` services, their ports, and the database volume. |
| `Dockerfile` | Builds the PHP and Apache image with the `pdo_mysql` extension. |

You will also create a `.env` file at the project root during setup. Git ignores it.

## Requirements

- Docker, running on your machine
- Docker Compose (the `docker compose` command)
- A web browser
- An internet connection, to download the Docker images and load Tailwind CSS from its CDN

You do not need to install PHP or MySQL yourself.

## Installation and setup

Run all commands from the project root, the folder that contains `docker-compose.yml`.

### 1. Get the project

Clone the repository, replacing `<repository-url>` with its address, then enter the folder:

```bash
git clone <repository-url> bookflow
cd bookflow
```

You can also download the project as an archive, extract it, and open a terminal in the extracted folder.

### 2. Create the `.env` file

Create a file named `.env` at the project root with these two variables. Replace the placeholders with passwords you choose:

```dotenv
MYSQL_ROOT_PASSWORD=<choose-a-root-password>
DB_PASSWORD=<choose-an-application-password>
```

Do this **before** starting the containers for the first time, because MySQL saves these passwords during its first start. Using only letters and digits avoids problems with characters such as `$`, which have a special meaning in this file.

### 3. Start the containers

```bash
docker compose up -d --build
```

Check that both `bookflow-web` and `bookflow-db` are running:

```bash
docker compose ps
```

On the first start, MySQL can need up to a minute to become ready. To follow its progress, run the command below and press `Ctrl+C` to stop watching:

```bash
docker compose logs -f db
```

### 4. Import the database

Docker creates an empty database. The tables must be imported from the SQL dump.

> **Warning:** the dump deletes and recreates all Bookflow tables. Import it once, on a new installation. Importing it again erases your books, members, loans, **and manager accounts**.

On Linux, macOS, or Git Bash:

```bash
docker compose exec -T db sh -c 'exec mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < database/bookflow_v2.sql
```

A warning about using a password on the command line is expected and does not mean the import failed.

On Windows PowerShell, where `<` is not supported, copy the file into the container and import it from there. Enter your `DB_PASSWORD` value when asked:

```powershell
docker compose cp database/bookflow_v2.sql db:/tmp/bookflow_v2.sql
docker compose exec db mysql -u bookflow_app -p mediatheque_db -e "source /tmp/bookflow_v2.sql"
```

To check the result, list the tables, again using your `DB_PASSWORD` value:

```bash
docker compose exec db mysql -u bookflow_app -p mediatheque_db -e "SHOW TABLES;"
```

You should see `book_categories`, `books`, `categories`, `loans`, `members`, and `users`.

### 5. Create the manager account

The dump contains no user accounts, so create one:

```bash
docker compose exec web php /var/www/bookflow/scripts/create_manager.php
```

See [Authentication and manager account](#authentication-and-manager-account) for what the script asks.

### 6. Open the application

Go to <http://localhost:8080> and sign in with the account you just created.

### Stopping and restarting

```bash
docker compose stop
docker compose start
```

Your data is kept in the `bookflow-data` Docker volume.

## Environment variables

You must set these two variables in `.env`:

| Variable | Purpose |
| --- | --- |
| `MYSQL_ROOT_PASSWORD` | Password for the MySQL `root` user |
| `DB_PASSWORD` | Password for the application's MySQL user, used by both the `db` and `web` services |

The project has no `.env.example` file, so create `.env` yourself. Never commit it or share its values.

These values are already set in `docker-compose.yml` and do not belong in `.env`:

| Variable | Service | Value |
| --- | --- | --- |
| `DB_HOST` | `web` | `db` |
| `DB_NAME` | `web` | `mediatheque_db` |
| `DB_USER` | `web` | `bookflow_app` |
| `MYSQL_DATABASE` | `db` | `mediatheque_db` |
| `MYSQL_USER` | `db` | `bookflow_app` |

`MYSQL_PASSWORD` (service `db`) also receives the value of `DB_PASSWORD`.

> **Important:** MySQL uses the `MYSQL_*` variables to create the database and application user only when its data directory is empty, which normally means the first start. Changing a password in `.env` later does not change it inside an existing database.

## Database

The database is named `mediatheque_db`.

### Tables

| Table | Purpose |
| --- | --- |
| `books` | Title, author, unique ISBN, publication year, and available copies |
| `categories` | Unique name and optional description |
| `book_categories` | Links books to categories |
| `members` | Library members: name, unique email, phone, join date, and status |
| `loans` | Borrow, due, and return dates for a member and a book. An empty return date means the loan is active. |
| `users` | Accounts that can sign in, with hashed passwords |

### Relationships

```text
books   1 ──── * book_categories * ──── 1 categories
members 1 ──── * loans           * ──── 1 books
users   (no foreign keys)
```

- A book can have several categories, and a category can contain several books.
- Each loan belongs to one member and one book. Members and books can have many loans over time.
- `users` are the people who sign in to Bookflow; `members` are the people who borrow books. The two tables are not linked, and loans do not record which user created them.

A book or member with any loan record, **including returned loans**, cannot be deleted. The database enforces this with foreign keys. The application checks that a category is not assigned to a book before deleting it.

### Importing the SQL dump

Import `database/bookflow_v2.sql` when the database has no tables, as described in [step 4](#4-import-the-database). It includes sample books, categories, anonymized members, and loans, but no user accounts.

You do not need to import `database/users.sql` as well.

## Authentication and manager account

There is no default username or password, and no registration page. Accounts are created from the command line, with the containers running and the database imported:

```bash
docker compose exec web php /var/www/bookflow/scripts/create_manager.php
```

The script asks for:

1. A username, which must not already exist.
2. An email address, which must not already exist.
3. A password, which is visible while you type.
4. The same password again. It repeats this question until both match.

It then displays `Manager account created successfully!`. The password is stored as a hash, not as plain text. Sign in with the **username**, not the email address.

Bookflow currently uses a manager-only setup: the script always creates a `manager` account. The `users` table also allows a `librarian` role, but the application has no librarian features and does not apply different permissions by role.

## Application access

| Service | Address on your computer | Container port |
| --- | --- | --- |
| Web application (`web`) | <http://localhost:8080> | 80 |
| MySQL (`db`) | `localhost:3311` | 3306 |

You only need port `3311` to connect with an external database client. Use the database `mediatheque_db`, the user `bookflow_app`, and your `DB_PASSWORD` value.

## Manual testing

Use test records that you create yourself, so the sample data stays intact.

**Login, logout, and access protection**

- [ ] Without signing in, open <http://localhost:8080/dashboard.php>. You are redirected to the login page.
- [ ] Sign in with a wrong password. `Invalid username or password.` appears.
- [ ] Sign in with your manager account. The dashboard opens.
- [ ] Click **Logout**, then open the dashboard URL again. You are redirected to the login page.

**Categories**

- [ ] Add a category. It appears in the list with 0 books.
- [ ] Add another category with the same name. An error appears.
- [ ] Edit the category. The change appears in the list.

**Books**

- [ ] Add a book with 1 copy and assign it to your test category.
- [ ] Try to add a book without a category, or with an existing ISBN. An error appears.
- [ ] Search for the book by title, then by author.
- [ ] Edit the book. The change appears in the catalog.

**Members**

- [ ] Add an active member. The member appears on the dashboard.
- [ ] Try to add another member with the same email. An error appears.
- [ ] Edit the member, then search by name and by email.

**Loans and available copies**

- [ ] Try to create a loan with a due date before the borrow date. An error appears.
- [ ] Create a loan for your test member and book, using today as the borrow date. It is listed as **Borrowed**, and the book now has 0 copies.
- [ ] Open **Add loans** again. The book is no longer offered.
- [ ] Click **Return Book**. The loan becomes **Returned**, and the book has 1 copy again.
- [ ] Create a second loan for the same book, then delete it without returning it. The book has 1 copy again.
- [ ] Add a member with the status **Suspended**. They are not offered in the loan form.

**Deletion restrictions**

- [ ] Try to delete your test category while the book uses it. The deletion is refused.
- [ ] Try to delete the test book and the test member while the returned loan exists. Both deletions are refused.
- [ ] Delete the returned loan. The number of copies does not change.
- [ ] Delete the test book, then the test members, then the test category. All deletions now succeed.

**Behavior to know about**

- The book form requires at least 1 copy, so a book whose copies are all on loan cannot be edited until one is returned.
- Returning a loan uses the current date. A loan whose borrow date is in the future cannot be returned yet.
- No success message appears after creating a loan. Check that it is at the top of the loans list.

## Troubleshooting

### The containers are not running

Make sure Docker is started, then check the containers and read their messages:

```bash
docker compose ps
docker compose logs web
docker compose logs db
```

If Compose warns that `DB_PASSWORD` or `MYSQL_ROOT_PASSWORD` is not set, check that `.env` exists at the project root and contains both variables. Then run `docker compose up -d` again.

### "Database connection failed."

1. If you have just started the project, wait a minute and refresh the page. MySQL may still be starting.
2. Check that `bookflow-db` is running with `docker compose ps`.
3. Read the exact error with `docker compose logs web`.
4. If you see `Access denied`, the password in `.env` probably differs from the one MySQL saved on its first start. Restore the original `DB_PASSWORD` value, then run `docker compose up -d`.

If you no longer have the original `DB_PASSWORD` but know the root password MySQL was first started with, you can set a new one without losing data. Open MySQL as `root`:

```bash
docker compose exec db mysql -u root -p
```

Then run this statement, using the same password as `DB_PASSWORD` in `.env`:

```sql
ALTER USER 'bookflow_app'@'%' IDENTIFIED BY '<your-DB_PASSWORD-value>';
```

Type `exit`, then run `docker compose up -d`.

### A port is already in use

Bookflow uses ports `8080` and `3311`. Stop the other program using the port, or change the **left** number in `docker-compose.yml`. For example, to use port 8081 for the application:

```yaml
ports:
  - "8081:80"
```

Run `docker compose up -d` again and open <http://localhost:8081>.

### The database is not initialized

If the login page opens but signing in causes an error, or the manager script reports that the table `mediatheque_db.users` does not exist, the dump has not been imported. Follow [step 4](#4-import-the-database), then create the manager account.

### "Invalid username or password."

- Enter the username, not the email address. Check for typing mistakes in the password, which is case-sensitive.
- If you imported the dump again, your account was erased. Run the manager script again.
- If you forgot the password, there is no reset feature. Run the script again with a different username and email.

### The pages have no styling

Tailwind CSS is loaded from a CDN. Check your internet connection and any browser extension that blocks scripts.

## Project context

Bookflow was built to practice:

- **Procedural PHP:** organizing an application into pages, configuration, and shared functions without a framework.
- **PDO and prepared statements:** passing user input to SQL queries safely, and using transactions for operations such as loans and returns.
- **Sessions and authentication:** password hashing, sign-in, logout, and page protection.
- **Server-side form validation:** checking submitted data in PHP before saving it.
- **Output escaping:** displaying stored and submitted text safely in HTML.
- **Relational database management:** designing tables, foreign keys, constraints, and a many-to-many relationship.

This is a learning project intended for local use, not a production-ready system.
