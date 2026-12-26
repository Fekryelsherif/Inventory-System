# Inventory Management API

[![Tests](https://github.com/Fekryelsherif/Inventory-System/actions/workflows/tests.yml/badge.svg)](https://github.com/Fekryelsherif/Inventory-System/actions/workflows/tests.yml)

[Swagger](https://inventory-system-production-211e7893.up.railway.app/api/documentation) · [CI](https://github.com/Fekryelsherif/Inventory-System/actions/workflows/tests.yml)

A Laravel REST API for inventory, purchasing, production, sales orders, waste, stock counts, and operational reporting. The system is designed for businesses that need batch-level stock control and accurate cost calculation, including food and beverage, retail, and light manufacturing workflows.

The core of the project is a FIFO inventory engine: every stock increase creates a costed batch, while stock decreases consume the oldest available batches first. Inventory changes run inside database transactions with row locking, and every movement records the quantity before and after the operation together with its unit and total cost.

## Live Demo

- **API:** https://inventory-system-production-211e7893.up.railway.app
- **Swagger UI:** https://inventory-system-production-211e7893.up.railway.app/api/documentation
- **Demo email:** `demo@inventory.test`
- **Demo password:** `Demo@Inventory2026!`

To try the protected endpoints:

1. Open Swagger UI and run `POST /api/auth/login` with the demo credentials above.
2. Copy the returned Sanctum token.
3. Click **Authorize** in Swagger UI and paste the token.
4. Run endpoints such as `GET /api/items`, `GET /api/categories`, or `GET /api/units`. You can also create a sales order to see FIFO stock deduction, cost, and profit calculation in action.

The live environment is an isolated interactive sandbox containing sample data for evaluation only, including units, categories, suppliers, raw and finished items, inventory batches, purchase orders, a goods receipt note, a recipe, production orders, sales orders, waste, a stock count, stock movements, and notifications. The demo account can create and update sandbox records so reviewers can exercise the workflows end to end; it has no access to real business data. Demo data may be changed by visitors or reset. The first request can take a little longer while the free hosting service wakes up.

## Highlights

- **FIFO batch costing** for orders, production, waste, and stock adjustments
- **Transaction-safe inventory operations** with `lockForUpdate` protection against concurrent stock updates
- **Purchase orders and goods receipt notes (GRN)** for supplier stock intake
- **Recipes and production orders** that consume ingredients and create costed output batches
- **Sales orders with automatic stock deduction**, cost calculation, and profit tracking
- **Waste management** with FIFO-based waste cost
- **Physical stock counts** with variance calculation and inventory reconciliation
- **Stock movement history** linked to the originating order, production run, waste record, or adjustment
- **Operational reports** for inventory value, profit, movements, variance, daily activity, and top products
- **Event-driven database notifications** for orders, production, purchasing, waste, and stock adjustments
- **Sanctum authentication**, OTP password reset, and user profile management
- **Swagger/OpenAPI documentation** for exploring the API

## Business Workflow

```text
Supplier
   |
   v
Purchase Order -> GRN -> Inventory Batch (quantity + unit cost)
                              |
          +-------------------+-------------------+
          |                   |                   |
          v                   v                   v
       Production          Sales Order          Waste
          |                   |                   |
          +--------- FIFO stock deduction --------+
                              |
                              v
                    Stock Movement History
                              |
                              v
              Reports: value, profit, variance
```

Items can be classified as `raw`, `semi-finished`, or `finished`. A recipe defines the ingredients required to produce an output item, so production can turn raw materials into semi-finished or finished stock while carrying the calculated production cost into the new inventory batch.

## Modules

| Module | Responsibility |
|---|---|
| Authentication | Login, logout, token refresh, OTP password reset, and profile |
| Catalog | Items, categories, and units |
| Suppliers | Supplier records used by purchasing |
| Purchasing | Purchase orders and goods receipt notes |
| Inventory | Current quantities, costed batches, and stock movements |
| Recipes | Ingredient lists and output quantity for produced items |
| Production | Production orders and execution with FIFO ingredient costing |
| Orders | Sales orders, automatic deduction, cost, and profit |
| Waste | Damaged or expired stock registration and costing |
| Stock Counts | Physical counts, variance, and reconciliation |
| Reports | Inventory, profit, movement, variance, daily, and top-product reports |
| Notifications | Database notifications generated from domain events |

## Architecture

The application separates HTTP handling, business rules, and persistence:

```text
app/
├── Contracts/
│   ├── Repositories/   Repository interfaces
│   └── Services/       Service interfaces
├── Events/             Domain events
├── Http/
│   ├── Controllers/    API controllers
│   └── Middleware/     Authentication and role middleware
├── Listeners/          Notification listeners
├── Models/             Eloquent models and relationships
├── Notifications/      Database notifications
├── Repositories/       Persistence implementations
├── Services/           Business logic and inventory workflows
└── Swagger/            OpenAPI endpoint definitions
```

Key design choices:

- Controllers delegate business operations to services.
- Services depend on repository contracts where persistence is abstracted.
- `InventoryService` centralizes stock increases, FIFO decreases, batch consumption, and movement recording so orders, production, waste, and stock counts share the same costing rules.
- Multi-item operations are wrapped in database transactions; if one item has insufficient stock, the whole operation is rolled back.
- Domain events decouple completed operations from notification delivery. Most notification listeners implement `ShouldQueue`, so they can run through a configured queue worker in production.

## Tech Stack

- PHP 8.3+
- Laravel 13
- MySQL
- Laravel Sanctum
- L5-Swagger / OpenAPI
- Laravel Events, Listeners, Notifications, and Queues
- PHPUnit

## Getting Started

### Prerequisites

- PHP 8.3 or newer with the extensions required by Laravel
- Composer
- MySQL

### Installation

```bash
git clone https://github.com/Fekryelsherif/Inventory-System.git
cd Inventory-System
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database connection in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventory_system
DB_USERNAME=root
DB_PASSWORD=
```

Create the database. To seed an administrator and/or the public demo dataset, set the relevant values in `.env` first:

```env
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=change-this-password
DEMO_USER_EMAIL=demo@inventory.test
DEMO_USER_PASSWORD=change-this-demo-password
```

Then run the migrations and seeders:

```bash
php artisan migrate --seed
```

Generate the API documentation and start the development server:

```bash
php artisan l5-swagger:generate
php artisan serve
```

The API is available at `http://127.0.0.1:8000/api`, and Swagger UI is available at:

```text
http://127.0.0.1:8000/api/documentation
```

No default administrator password is stored in the codebase. The administrator and demo seeders are idempotent and read their credentials from environment variables.

OTP password reset sends email through Laravel Mail, so configure the `MAIL_*` settings in `.env` before testing that flow. The default queue connection is `sync`; configure a production queue connection and worker if notifications should be processed asynchronously.

## Authentication

Protected endpoints require a Sanctum bearer token:

```http
Authorization: Bearer <token>
Accept: application/json
```

Obtain a token through:

```http
POST /api/auth/login
```

## Main API Endpoints

All routes below are prefixed with `/api`. Resource modules expose the standard list, create, show, update, and delete operations unless noted otherwise.

| Area | Base endpoint | Notes |
|---|---|---|
| Authentication | `/auth` | `login`, `logout`, `refresh-token`, `send-otp`, `reset-password-otp` |
| Profile | `/profile` | Show and update the authenticated user |
| Items | `/items` | Raw, semi-finished, and finished items |
| Categories | `/categories` | Item classification |
| Units | `/units` | Units of measure |
| Suppliers | `/suppliers` | Supplier management |
| Purchase Orders | `/purchases` | Purchasing documents and line items |
| GRNs | `/grns` | Goods receipt and stock intake |
| Recipes | `/recipes` | Ingredients and production output |
| Production | `/productions` | Includes `POST /productions/{id}/execute` |
| Orders | `/orders` | Sales, FIFO deduction, cost, and profit |
| Waste | `/wastes` | Waste registration and costing |
| Stock Counts | `/stock-counts` | Includes `POST /stock-counts/{id}/apply` |
| Reports | `/reports` | `inventory`, `profit`, `movement`, `variance`, `daily`, `top-products` |
| Notifications | `/notifications` | Unread list/count, mark read, mark all read, delete |

For request bodies, responses, and authentication details, use the generated Swagger documentation.

## Inventory Costing Example

When stock is received, the system stores a separate batch with its quantity, remaining quantity, unit cost, and receipt time. When stock is consumed:

1. Available batches are loaded oldest-first and locked for update.
2. Quantities are taken from each batch until the requested amount is fulfilled.
3. The consumed cost is calculated from the actual batch costs.
4. The inventory total and batch remaining quantities are updated.
5. A stock movement is stored with before/after quantities, unit cost, total cost, and a polymorphic reference to the source document.

This makes sales profit, production cost, waste cost, and inventory valuation traceable to the batches that supplied the stock.

## Testing

Run the automated test suite with:

```bash
php artisan test
```

The feature tests cover the core FIFO order flow: selling 12 units supplied by batches of 10 at a unit cost of 5 and 10 at a unit cost of 8 produces a total cost of 66 and leaves 8 units in the newer batch. They also verify that an order exceeding available stock is rolled back without changing batches, inventory, orders, or stock movements. GitHub Actions runs the suite on every push to `main` and on pull requests.

## Roadmap

- Multi-branch and multi-warehouse stock
- Accounting and e-invoicing integrations
- Expanded automated test coverage for production workflows
- Real-time dashboard updates
- Demand forecasting and reorder suggestions

## Author

**Ahmed Fekry** — Backend Developer specializing in PHP and Laravel.

- GitHub: [github.com/Fekryelsherif](https://github.com/Fekryelsherif)
- LinkedIn: [linkedin.com/in/ahmed-fekry-7b862a217](https://www.linkedin.com/in/ahmed-fekry-7b862a217)
