# AgriMarket

One Laravel application with two interfaces that share the same codebase, configuration and database:

| Interface | Layout | Stylesheet | URL prefix | Route names |
|---|---|---|---|---|
| Customer | `layouts/public`, `layouts/app`, `layouts/seller` | `public/css/app.css` | `/` | `landing`, `home`, `products`, `wishlist`, `settings.*`, `seller.*` ... |
| Administrator | `layouts/admin` | `public/css/admin.css` | `/admin` | `admin.dashboard`, `admin.users*`, `admin.produce*`, `admin.livestock*`, `admin.service-providers*`, `admin.categories*`, `admin.orders*`, `admin.settings.*` |

## Installation

Requires PHP 8.4.1+ (the versions in `composer.lock` need it), with `pdo_sqlite` or `pdo_mysql`, and Composer.

```bash
composer install
cp .env.example .env          # only if you have no .env yet
php artisan key:generate      # only for a new .env
```

## Database setup

SQLite is the default. For an existing database, keep your current `DB_*` values in `.env`.

```bash
touch database/database.sqlite   # new SQLite setups only
php artisan migrate              # adds missing tables and users.role; keeps data
```

Do not use `migrate:fresh` or `db:wipe` on a database you want to keep.

## Run

```bash
php artisan serve
```

Customer interface: <http://localhost:8000>. Administrator sign-in: <http://localhost:8000/admin/login>.

## CRUD modules

All administrator modules live under `/admin` behind `auth` + `admin` middleware (customers get 403, guests are sent to the admin login).

| Module | URL | What it does |
|---|---|---|
| Users | `/admin/users` | List with search and pagination, create, edit (blank password keeps the current one), delete. You cannot delete yourself, the last administrator, or a user who has orders. Roles are set explicitly, never mass-assigned. Password hashes are never rendered. |
| Produce | `/admin/produce` | List with search, filters (featured, inactive/sold, out of stock) and pagination, view, create, edit, delete, image upload. Fields: unit, harvest date. |
| Livestock | `/admin/livestock` | Same as produce. Fields: weight, purpose. |
| Service providers | `/admin/service-providers` | Same as produce. Fields: service area, availability. |
| Categories | `/admin/categories` | Create, edit, delete per type. A category that still has listings cannot be deleted or change type. |
| Orders | `/admin/orders` | List (filter by status), view customer, items and history, and move the status along `pending -> confirmed -> shipped -> delivered` (cancel allowed from pending or confirmed). Delivered and cancelled are final. Items, totals and customers cannot be edited, and orders cannot be deleted. Every change is stored in `order_status_histories`. |

Produce, livestock and service providers share one `listings` table and one controller (`Admin\ListingController`); the type comes from the route, not from form data.

Customer side:

- `/products` lists active listings, with search and filters (type, category, location, price range, in stock).
- `/wishlist` doubles as the cart: add, change quantity, remove. `/checkout` creates an order, takes the stock and empties the list.
- `/orders` shows only the signed-in customer's orders; a pending order can be cancelled, which returns the stock.
- `/seller/listings` lets a user create, edit, delete, mark sold and relist their own listings.
- `/seller/reports` ("All reports") is the seller's analytics page: revenue, orders, active listings, product views and units sold with change vs the previous period; sales and buyer-engagement charts (7/30/90 days, 12 months or a custom range, daily/weekly/monthly); listing performance with search, status filter, sorting and flags (top performer, sold out, low stock, needs attention, low engagement); top listings; recent activity; the seller's order history with order and payment filters; and CSV export of orders and listings. `/seller/reports/listings/{id}` is the same report for one listing. Every figure comes from `App\Services\SellerReports` and only covers the signed-in seller's own listings. Revenue and units sold count orders whose payment is completed, use the seller's own items only, and leave out shipping. Charts are drawn by `public/js/seller-reports.js` (no chart library).
- Product page views and wishlist / cart additions are recorded in `listing_events` (a repeat view by the same visitor within 30 minutes counts once, and sellers viewing their own listing are not counted). Nothing is backfilled, so these figures start when the migration runs. AgriMarket has no buyer reviews yet, so the seller rating card says so instead of showing a number.
- `/settings` saves profile, picture, contact details and password (admins use `/admin/settings`).

- `/notifications` lists order, payment and listing updates, with unread counts, mark all as read and remove.
- `/messages` is direct chat between buyers and sellers, started from "Message seller" on a product or order. An open conversation checks for replies every 5 seconds. Listings without a seller account (for example the sample data) have no one to message.

Users have a detail page at `/admin/users/{id}`, listings show their stock history, and the dashboard reads real figures.

**Payments are not collected.** "GCash" and "Cash on Delivery" are only recorded on the order, and no e-receipt is emailed. The shipping fee is a flat `SHIPPING_FEE` (default 150).

### Database tables

`categories`, `listings` (belongs to `categories` and to a seller `users` row), `orders` (belongs to `users`), `order_items` (belongs to `orders`, optionally `listings`), `order_status_histories`, `wishlist_items`, `listing_events`, `stock_movements`, `notifications` and `messages`. The migrations are additive and do not touch existing data.

### Sample data

```bash
php artisan db:seed --class=CatalogSeeder   # loads the sample items from the original design; safe to repeat
```

For a presentation, `DemoSeeder` loads an admin, three sellers, two buyers, the 12 home-page categories (Fresh Fruit through Transportation & Hauling) with seller listings in each, and nine orders whose transactions cover every status (completed, pending, failed, cancelled), spread over the last two weeks. Use it on a local demo database only: every demo account uses the password `Demo@2026`.

```bash
php artisan db:seed --class=DemoSeeder      # does nothing if the demo data is already there
```

### Image storage

Uploads (JPG, PNG or WebP, max 4 MB) are stored on the `public` disk under `storage/app/public/listings`. Create the public link once:

```bash
php artisan storage:link
```

Replaced or deleted listings remove their old file. Bundled design images in `public/images` are never deleted. SVG uploads are intentionally not accepted because they can carry scripts.

## Authentication

- **Registration** (`/signup`): name, unique email (case-insensitive), password with confirmation, and acceptance of the terms. Passwords need 8+ characters, upper and lower case letters and a symbol. New accounts are always customers and are signed in immediately.
- **Login** (`/login` or `/admin/login`): both use the same handler (`POST /login`). Admins go to `/admin/dashboard`, customers to `/home`. The session is regenerated, and 5 failed attempts per email and IP are temporarily blocked. "Save Login" keeps you signed in.
- **Logout** (`POST /logout`): invalidates the session and renews the CSRF token.
- **Password hashing**: the `hashed` cast on `App\Models\User` hashes every password (bcrypt by default). Plain text is never stored.
- **Middleware**: `auth` protects signed-in customer pages; `auth` + `admin` protect `/admin/*` (customers get 403); `guest` covers login and signup. All forms that change state carry a CSRF token.

## Admin and customer accounts

No account or password ships with the project.

- Customer: register at `/signup`.
- Admin: run `php artisan agrimarket:make-admin` and answer the prompts. Entering an existing email offers to promote that user.

If you ran the old seeder, a `test@example.com` account with a well-known password may exist. Delete it.

## Tests

```bash
composer test
```

Tests use an in-memory SQLite database (see `phpunit.xml`); a `.env` with an `APP_KEY` must exist. Use `composer test`, which clears cached configuration first, so tests cannot run against your real database.

Feature tests for the CRUD modules are in `tests/Feature/Admin`, `tests/Feature/Customer` and `tests/Feature/Seller`. They cover create, read, update, delete, validation, duplicates, image upload and removal, status transitions, and access control for customers and guests.

Manual check: register a customer, log out, create an admin, log in at `/admin/login`, then confirm a customer gets 403 on `/admin/dashboard`.

## Not yet implemented

Password reset ("forgot password"), Google/Apple sign-in, email verification, online payment and e-receipts, the "Advertise" and "Share" buttons, the admin sidebar search box, the "Delivery", "Pickup" and "Negotiable" search filters, buyer reviews and seller ratings, and more than one photo per listing (only the first chosen photo is saved).

## Conventions

- Customer Blade views live in `resources/views/{pages,app,auth,settings,seller,partials,layouts}`; administrator views in `resources/views/admin` and `resources/views/components/admin`.
- `<x-icon>` is the customer icon set; `<x-admin.icon>` is the administrator icon set. They intentionally differ, so do not mix them.
- Roles: `users.role` is `customer` (default) or `admin`. It is not mass assignable.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
