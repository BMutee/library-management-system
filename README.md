# Panahi Library

A library management system built with Laravel, React, Inertia, and SQLite. It stores library, member, loan, and reservation records in a local database.

## Features

- Book catalog search, inventory updates, and protected deletion
- Member registration, profile editing, and suspension
- Loan issue/return tracking and overdue dashboard
- FIFO reservations, with queued reservations taking priority over direct loans
- Administrator-editable library name, logo, contact details, multilingual welcome messages, and lending rules
- English, Persian, and Pashto interface with automatic right-to-left layout for Persian and Pashto
- Persian and Pashto typography use the bundled Calibri font at `resources/fonts/calibri.ttf`
- Local administrator bootstrap; no shared or seeded password
- Local SQLite storage that does not require a hosted database service

Fresh installations do not preload books, members, loans, or reservations. After signing in as an administrator, open **Settings → Library** to update the library name, contact details, welcome messages in all three languages, logo, and lending rules. The selected interface language is saved in a cookie.

The bundled font has licensing terms separate from this project's MIT license. Confirm those terms allow redistribution before publishing or deploying the font asset.

## Requirements

- PHP 8.4.1 or newer with PDO SQLite enabled
- Composer 2
- Node.js 22 or newer and npm

## Install

```powershell
git clone https://github.com/BMutee/library-management-system.git
cd library-management-system
composer run setup
php artisan library:bootstrap-admin
```

The setup script installs dependencies, creates the local SQLite database, generates the application key, applies migrations, initializes library settings, and builds the frontend. It does not create an administrator or preload library records. The administrator command prompts for your name, email, and a password; passwords must be at least 12 characters and include uppercase, lowercase, a number, and a symbol. It only works before the first account exists.

Start the application in separate terminals:

```powershell
php artisan serve
npm run dev
```

Open <http://127.0.0.1:8000> and sign in with the administrator account you created. Public staff registration is disabled. Do not commit `.env` or real user data.

## Database setup and reset

`php artisan db:seed` initializes default library settings without adding users or library records. For a clean local reset, run:

```powershell
php artisan migrate:fresh --seed
```

This permanently removes all local accounts and library records before rebuilding the database. Do not run it against data you need to keep.

Existing installations are not cleared by updates. Review current catalog and member records before relying on them, and remove or edit only records you have confirmed.

The SQLite file is `database/database.sqlite` and is ignored by Git. Back it up using your normal local database backup process.

## Checks

```powershell
php artisan test
npm run types:check
npm run check
npm run build
```

Wayfinder route types are generated automatically by the npm development and build scripts.

## Security notes

- No default administrator credentials are included.
- Create the first admin from a trusted server terminal. Protect access to that terminal and the SQLite file.
- Configure HTTPS, production environment settings, a real mail provider, and backups before deployment.
- Review all database records and permissions before using the system with library data.

## License

This project is released under the MIT License. See [LICENSE](./LICENSE).
