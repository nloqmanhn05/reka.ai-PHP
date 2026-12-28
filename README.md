# reka.ai

Full-stack PHP & MySQL web application for **reka.ai** — a Malaysia-based studio building custom autonomous AI agents for SMEs, featuring a public marketing website, role-based authentication, a Customer Portal, and an Admin Portal.

---

## Features

### Public Website
- **Home** (`index.php`): Hero overview, core beliefs, discovery call / inquiry form persisted to MySQL (`inquiries` table).
- **About** (`about.php`): Studio overview and founding team introduction.
- **Contact** (`contact.php`): Founding team directory and direct contact links.
- **Experience** (`experience.php`): Featured engineering and hackathon project showcase (`Zoey AI`, `Yes Or No`, `Flower`, `Fintech`).
- **Pricing & Services** (`princing.php`): 4-tier plan comparison (`Starter`, `Plus`, `Premium`, `Custom`) loaded dynamically from MySQL (`plans` table, with static fallback in `includes/packages.php`).

### Authentication
- **Sign In** (`signin.php`): Authenticates against MySQL `users` (`password_verify`), enforces `admin@reka.com` for administrator access, and redirects by role (`portal/admin/admindashboard.php` or `portal/user/dashboard.php`).
- **Sign Up** (`signup.php`): Registers new customer accounts (`role = 'user'`), prevents duplicate emails and reserved admin addresses, starts the session, and redirects to the Customer Dashboard.
- **Forgot Password** (`forgot-password.php`): 2-step customer password reset backed by `users`.
- **Log Out** (`logout.php`): Destroys the session and redirects back to `index.php`.

### Customer Portal (`portal/user/`)
Protected by `require_role('user')` and scoped to the signed-in customer:
- **Dashboard** (`dashboard.php`): Active orders summary, delivered agents count, next delivery ETA, and active AI agents table with monthly token usage donut charts and agent termination.
- **Orders** (`myorder.php`): Active orders list, order invoice detail modal, order cancellation (`payments.status = 'cancelled'`), and recent order activity timeline (`order_activity`).
- **Usage / Request Agent** (`billing.php` & `submit-payment.php`): Plan comparison, checkout form, order persistence to `payments`, automatic `user_agents` provisioning for agent plans, and printable order confirmation view.
- **Profile** (`userprofile.php`): Read-only account overview with modal editing persisted to `users`.

### Admin Portal (`portal/admin/`)
Protected by `require_role('admin')` (restricted to `admin@reka.com`):
- **Dashboard** (`admindashboard.php`): Summary metrics (`Total of users`, `Number of order`, `Number of agents`) and active client-agent billing overview.
- **Users** (`user.php`): Customer registration records with aggregated token usage donut charts, CSV export (`?export=csv`), and printable PDF report modal.
- **Plans** (`plan.php`): Full CRUD for service plans via a 3-step wizard modal (basic info & pricing, description & features, confirmation) and delete confirmation modal.
- **Profile** (`padmin.php`): Administrator profile view and editable details.

---

## Tech Stack
- **Backend**: PHP 8+ (`mysqli` procedural `mysqli_connect()` with prepared statements)
- **Database**: MySQL 8+ (`config/database.php`, auto-created & seeded via `includes/db.php`)
- **Frontend**: HTML5, CSS3 (`assets/css/style.css`, `assets/css/dashboard.css`), Tailwind CSS (auth pages), Bootstrap Icons, Vanilla JS (`assets/js/main.js`, `assets/js/rail-state.js`)

---

## Local Setup

1. **Configure MySQL** in `config/database.php` (defaults: host `localhost`, port `3306`, database `reka`, user `reka`, password `reka123`).
2. **Create the database** in MySQL:
   ```sql
   CREATE DATABASE IF NOT EXISTS reka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Tables (`inquiries`, `users`, `plans`, `user_agents`, `payments`, `order_activity`) and initial demo data are automatically created on first connection by `includes/db.php`, or you can import the modular SQL files in `database/` (`user.sql`, `plan.sql`, `agent.sql`, `payment.sql`, `activity.sql`, `inquries.sql`).
3. **Run the PHP development server**:
   ```bash
   php -S localhost:8000
   ```
4. **Open in browser**: `http://localhost:8000`

### Demo Accounts
- **Admin**: `admin@reka.com` / `reka123`
- **Customer**: `ahmad@kopico.my` / `reka123` (or create a new account at `signup.php`)

---

## Project Structure

```text
reka.ai-static-version-/
├── index.php                  # Public landing page
├── about.php                  # About studio & founders
├── contact.php                # Team directory
├── experience.php             # Project showcase
├── princing.php               # Dynamic pricing & services
├── signin.php                 # Role-based sign in
├── signup.php                 # Customer registration
├── logout.php                 # Session logout -> index.php
├── config/
│   └── database.php           # MySQL PDO configuration
├── database/                  # Modular SQL schemas & seed data
│   ├── user.sql
│   ├── plan.sql
│   ├── agent.sql
│   ├── payment.sql
│   ├── activity.sql
│   └── inquries.sql
├── includes/                  # Shared backend helpers & layout partials
│   ├── db.php                 # PDO connection, auto-migration & seeding
│   ├── auth.php               # Session & role guards
│   ├── packages.php           # Catalog defaults & payment options
│   ├── header.php
│   ├── footer.php
│   └── breadcrumb.php
├── portal/
│   ├── user/                  # Customer portal (dashboard, myorder, billing, userprofile)
│   └── admin/                 # Admin portal (admindashboard, user, plan, inquiry, padmin)
└── assets/                    # CSS, JS, fonts, images, videos, PDF catalog, project clips
```
