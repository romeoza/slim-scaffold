# Slimbase Scaffold

> **A production-ready Slim 4 ADR project skeleton** — PHP-DI · Twig · Medoo · Phinx · Casbin RBAC · PSR-14 events · Tracy debugbar

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php)](https://php.net)
[![Slim](https://img.shields.io/badge/Slim-4.x-74E291?logo=slim)](https://slimframework.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

---

## Table of Contents

1. [Quick Start](#quick-start)
2. [Project Structure](#project-structure)
3. [Architecture — ADR](#architecture--adr)
4. [Configuration](#configuration)
5. [Routing](#routing)
6. [Database & Query Builder](#database--query-builder)
7. [Repository Pattern](#repository-pattern)
8. [The Result Type](#the-result-type)
9. [Actions](#actions)
10. [Services](#services)
11. [Commands / DTOs](#commands--dtos)
12. [Enums](#enums)
13. [Events & Listeners (PSR-14)](#events--listeners-psr-14)
14. [Authentication](#authentication)
15. [Views — Twig](#views--twig)
16. [Flash Messages](#flash-messages)
17. [Request Validation](#request-validation)
18. [Migrations — Phinx](#migrations--phinx)
19. [RBAC — Casbin](#rbac--casbin)
20. [Error Handling — Tracy](#error-handling--tracy)
21. [Core Package](#core-package)
22. [Todo App Reference](#todo-app-reference)
23. [Publishing to Packagist](#publishing-to-packagist)
24. [Roadmap](#roadmap)

---

## Quick Start

### Option A — `composer create-project` (recommended)

```bash
composer create-project romeoza/slim-scaffold my-app
cd my-app
```

Composer will copy `.env.example` → `.env` automatically and print next-step instructions.

### Option B — clone from GitHub

```bash
git clone https://github.com/romeoza/slim-scaffold.git my-app
cd my-app
composer install
cp .env.example .env
```

### Finish setup

```bash
# 1. Edit .env with your database credentials
#    Set base_url to match your web server path

# 2. Create the database
mysql -u root -e "CREATE DATABASE myapp_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Run migrations
vendor/bin/phinx migrate

# 4. Visit
open http://localhost/my-app/public/
```

---

## Project Structure

```
my-app/
├── .env                        ← environment config (gitignored)
├── .env.example                ← committed template
├── composer.json
├── phinx.php                   ← migration config
│
├── config/
│   ├── boot.php                ← bootstrap: DI container → Slim → middleware → routes
│   ├── const.php               ← PHP constants (log paths, session keys)
│   ├── ioc.php                 ← PHP-DI container definitions
│   ├── middleware.php          ← global middleware registration
│   ├── policy.php              ← Casbin policy rules
│   └── settings.php            ← error reporting, timezone
│
├── core/                       ← framework layer (also published as romeoza/slim-scaffold-core)
│   ├── composer.json
│   └── src/
│       ├── Adapters/DataStore.php        ← port (interface)
│       ├── Backend/SQLDatabase.php       ← adapter (Medoo wrapper)
│       ├── Domain/Repository.php         ← abstract base repository
│       ├── Event/EventDispatcher.php
│       ├── Event/ListenerProvider.php
│       ├── Http/RequestValidator.php     ← Valitron wrapper → Result
│       ├── Psr/EventDispatcher/          ← bundled PSR-14 interfaces
│       ├── Query/QueryBuilder.php        ← fluent per-query builder
│       ├── Query/QueryBuilderInterface.php
│       ├── Responder/TwigViewExtension.php
│       ├── Result.php                    ← typed Ok/Fail wrapper
│       └── Utils/{Session,FlashMessage}.php
│
├── db/
│   └── migrations/             ← Phinx migration classes
│
├── logs/
│   ├── debug/
│   └── error/
│
├── public/
│   ├── .htaccess               ← all requests → index.php
│   └── index.php               ← entry point
│
├── src/                        ← your application code
│   ├── Action/                 ← one class per use-case (ADR Action)
│   ├── Command/                ← request DTOs
│   ├── Enum/                   ← PHP 8.1 backed enums
│   ├── Event/                  ← domain event value objects
│   ├── Lib/                    ← app-level helpers (Helper, Session, FlashMessage, ViewExtension)
│   ├── Middleware/             ← HTTP middleware (AuthMiddleware, …)
│   ├── Repository/             ← data-access layer
│   │   └── Query/              ← CQRS read models (DashboardStatsQuery, …)
│   ├── Responder/Respond.php   ← response helpers (view / redirect / json)
│   └── Service/                ← business logic services
│
├── tests/                      ← PHPUnit test suites
└── ui/
    ├── layouts/                ← Twig base layouts
    ├── routes/routes.php       ← route definitions
    └── {feature}/              ← feature Twig templates
```

---

## Architecture — ADR

Slimbase follows the **Action–Domain–Responder** pattern:

```
HTTP Request
     │
     ▼
  Action          ← thin HTTP adapter; reads request, calls domain, returns response
     │
     ▼
 Service / Repository  ← domain logic; no HTTP knowledge
     │
     ▼
 Responder (Respond)   ← builds PSR-7 response (view / redirect / JSON)
     │
     ▼
HTTP Response
```

| Layer | Responsibility | Rule |
|---|---|---|
| **Action** | Parse request → call domain → return response | No business logic |
| **Service** | Orchestrate repositories, fire events, enforce rules | No HTTP |
| **Repository** | One table, CRUD + domain queries | Returns `?array` or `Result` |
| **Responder** | Render Twig / redirect / JSON | No domain calls |

---

## Configuration

All environment values live in `.env` (INI format). On boot, `Helper::configDef()` parses this file and defines each key as an uppercase PHP constant.

```ini
; .env
dev_mode    = true
base_url    = "http://localhost/my-app/public"
app_name    = "My App"

db_driver   = "mysql"
db_host     = "127.0.0.1"
db_name     = "myapp_db"
db_user     = "root"
db_pass     = ""
```

After boot the constants `DEV_MODE`, `BASE_URL`, `DB_NAME`, etc. are available everywhere.

`config/const.php` defines static constants that never change between environments:

```php
define('ERR_LOG_DIR', __DIR__ . '/../logs/error');
define('FLASH_MSG_KEY', 'myapp_flash_abc123');
define('CURRENT_USER_KEY', 'myapp_user_def456');
```

> **Best practice** — use opaque UUIDs for session keys so they don't collide across
> apps on the same domain.

---

## Routing

Routes are defined in `ui/routes/routes.php` and registered in `config/boot.php`.

```php
// ui/routes/routes.php
return function (App $app) {

    // Public routes
    $app->get('/auth/login',  [LoginAction::class, 'showForm'])->setName('auth.login');
    $app->post('/auth/login', [LoginAction::class, 'handleLogin']);
    $app->get('/auth/logout', LogoutAction::class)->setName('auth.logout');

    // Protected group — AuthMiddleware applied to all
    $app->group('', function (RouteCollectorProxy $group) {

        $group->get('/dashboard', DashboardAction::class)->setName('dashboard');

        $group->get('/products',             ListProductsAction::class)->setName('products.index');
        $group->get('/products/create',      [CreateProductAction::class, 'showForm']);
        $group->post('/products/create',     [CreateProductAction::class, 'handle']);
        $group->get('/products/{id}/edit',   [EditProductAction::class, 'showForm']);
        $group->post('/products/{id}/edit',  [EditProductAction::class, 'handle']);
        $group->post('/products/{id}/delete', DeleteProductAction::class);

    })->add(AuthMiddleware::class);
};
```

**Base path** is set automatically in `config/boot.php`:

```php
$app->setBasePath(rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
```

This strips `/my-app/public` so routes are registered as `/dashboard`, not `/my-app/public/dashboard`.

> **Tip** — always set `BASE_URL` including `/public` in your `.env` so redirects
> and Twig `base_url()` produce correct absolute URLs.

---

## Database & Query Builder

All database access goes through a three-layer stack:

```
Core\Adapters\DataStore           ← interface (port)
        ↓
Core\Backend\SQLDatabase          ← factory; creates a QueryBuilder per call
        ↓
Core\Query\QueryBuilder           ← stateful per-query builder (Medoo under the hood)
        ↓
Feature repositories              ← extend Core\Domain\Repository
```

### QueryBuilder API

Each `$this->db->store('table')` call returns a **fresh** `QueryBuilder` instance — state never leaks between queries.

```php
// SELECT all
$this->db->store('products')->read();

// SELECT with columns + filter
$this->db->store('products')
    ->choose(['id', 'name', 'price'])
    ->filter(['is_active' => 1, 'ORDER' => ['name' => 'ASC']])
    ->read();

// SELECT with JOIN
$this->db->store('orders')
    ->withJoin(['[>]customers' => ['customer_id' => 'id']])
    ->choose(['orders.id', 'customers.name(customer_name)', 'orders.total'])
    ->filter(['orders.status' => 'pending'])
    ->read();

// INSERT (plain)
$this->db->store('products')->values([
    'name'  => 'Cape Malay Spice',
    'price' => 49.99,
])->save();

// INSERT — skip if duplicate exists
$this->db->store('products')
    ->values(['slug' => 'cape-malay', 'name' => 'Cape Malay Spice'])
    ->exceptIf(['slug' => 'cape-malay'])
    ->save();

// INSERT — upsert (update on duplicate)
$this->db->store('products')
    ->values(['slug' => 'cape-malay', 'price' => 49.99])
    ->exceptIf(['slug' => 'cape-malay'])
    ->thenUpdate(['price' => 49.99])
    ->save();

// UPDATE
$this->db->store('products')
    ->set(['stock_qty' => 10, 'updated_at' => date('Y-m-d H:i:s')])
    ->identifiedBy(['id' => 42])
    ->update();

// DELETE
$this->db->store('products')->delete(['id' => 42]);

// EXISTS check
$exists = $this->db->store('products')->has(['slug' => 'cape-malay']); // bool

// Raw SQL (reports / complex aggregates)
$rows = $this->db->store('')->raw("
    SELECT category_id, COUNT(*) AS total
    FROM products
    WHERE is_active = 1
    GROUP BY category_id
")->execute();
```

> All `save()`, `update()`, `delete()` return `bool`.  
> `read()` and `execute()` return `array`.  
> Errors in DEV_MODE throw `RuntimeException`; in production they're stored in `getError()`.

---

## Repository Pattern

All repositories extend `Core\Domain\Repository` and receive `DataStore` via constructor injection (PHP-DI wires this automatically).

```php
<?php
declare(strict_types=1);

namespace App\Repository;

use Core\Domain\Repository;
use Core\Result;

class ProductRepository extends Repository
{
    protected string $table = 'products';

    // ── Reads ─────────────────────────────────────────────────────────────

    /** Single record — returns null if not found */
    public function findById(int $id): ?array
    {
        return $this->fetchOne($this->table, ['id' => $id]);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->fetchOne($this->table, ['slug' => $slug]);
    }

    public function all(): array
    {
        return $this->db->store($this->table)->read();
    }

    public function active(): array
    {
        return $this->db->store($this->table)
            ->filter(['is_active' => 1, 'ORDER' => ['name' => 'ASC']])
            ->read();
    }

    // ── Writes ────────────────────────────────────────────────────────────

    public function create(array $data): Result
    {
        $ok = $this->db->store($this->table)->values($data)->save();
        return $ok ? Result::ok() : Result::fail('Could not create product.');
    }

    public function update(int $id, array $data): Result
    {
        $ok = $this->db->store($this->table)
            ->set($data)
            ->identifiedBy(['id' => $id])
            ->update();
        return $ok ? Result::ok() : Result::fail('Could not update product.');
    }

    public function delete(int $id): Result
    {
        $ok = $this->db->store($this->table)->delete(['id' => $id]);
        return $ok ? Result::ok() : Result::fail('Product not found.');
    }
}
```

### Base repository helpers (protected)

| Method | Signature | Returns |
|---|---|---|
| `fetchOne` | `(string $table, array $where)` | `?array` |
| `fetchWhere` | `(string $table, array $where)` | `array` |
| `fetchColumns` | `(string $table, array $cols)` | `array` |
| `fetchColumnsWhere` | `(string $table, array $cols, array $where)` | `array` |

### CQRS read models

For dashboard-style aggregates that span multiple tables, create a dedicated **read model** that does NOT extend `Repository`. It takes `DataStore` directly.

```php
// src/Repository/Query/DashboardStatsQuery.php
class DashboardStatsQuery
{
    public function __construct(private readonly DataStore $db) {}

    public function summary(): array { /* raw SQL aggregates */ }
    public function revenueByMonth(): array { /* … */ }
}
```

This keeps write repositories clean and makes reporting queries easy to test in isolation.

---

## The Result Type

`Core\Result` is a typed Ok/Fail wrapper that replaces ambiguous `bool`/`null`/`array` returns.

```php
// Producing a Result
Result::ok();                     // success, no value
Result::ok($product);             // success, carries a value
Result::fail('Slug already used'); // single error string
Result::fail(['name' => 'Required', 'price' => 'Must be > 0']); // validation errors

// Consuming a Result
$result = $productService->create($cmd);

if ($result->isOk()) {
    $id = $result->value;  // mixed — whatever was passed to ok()
}

if ($result->isFail()) {
    $result->errorMessage();  // first error as string → flash to user
    $result->errors();        // flat string[] → pass to Twig for field errors
}
```

---

## Actions

An Action is a **single invokable class** (or a class with `showForm` / `handle` methods for two-step form flows).

```php
// src/Action/Product/CreateProductAction.php
class CreateProductAction
{
    public function __construct(
        private readonly Respond         $res,
        private readonly ProductService  $products,
    ) {}

    /** GET /products/create — render empty form */
    public function showForm(
        ServerRequestInterface $request,
        ResponseInterface      $response
    ): ResponseInterface {
        return $this->res->withView($response, 'products/create.twig');
    }

    /** POST /products/create — process submission */
    public function handle(
        ServerRequestInterface $request,
        ResponseInterface      $response
    ): ResponseInterface {
        $cmd    = ProductCommand::fromRequest($request);
        $result = $this->products->create($cmd);

        return $result->isOk()
            ? $this->res->withRedirect($response, BASE_URL . '/products', ['success' => 'Product created.'])
            : $this->res->withView($response, 'products/create.twig', ['errors' => $result->errors(), 'cmd' => $cmd]);
    }
}
```

**Conventions**
- One class = one use-case
- Constructor receives only what the action needs (injected by PHP-DI)
- No business logic — delegate everything to a Service or Repository
- Return a PSR-7 response; never `echo` or `exit`

---

## Services

Services hold business logic that doesn't belong in an Action (too complex, reused across actions, needs to fire events).

```php
// src/Service/ProductService.php
class ProductService
{
    public function __construct(
        private readonly ProductRepository  $products,
        private readonly CategoryRepository $categories,
        private readonly EventDispatcher    $events,
    ) {}

    public function create(ProductCommand $cmd): Result
    {
        // Validate business rules
        if ($this->products->slugExists($cmd->slug)) {
            return Result::fail('A product with that slug already exists.');
        }

        $result = $this->products->create($cmd->toArray());

        if ($result->isOk() && $cmd->stockQty <= $cmd->lowStockThreshold) {
            $this->events->dispatch(new LowStockEvent(
                productId:   $result->value,
                productName: $cmd->name,
                currentStock: $cmd->stockQty,
                threshold:   $cmd->lowStockThreshold,
            ));
        }

        return $result;
    }
}
```

---

## Commands / DTOs

A Command is a **read-only DTO** that parses and validates raw HTTP input into a typed object. It prevents raw `$_POST` arrays from polluting your domain layer.

```php
// src/Command/ProductCommand.php
final class ProductCommand
{
    public function __construct(
        public readonly string  $name,
        public readonly string  $slug,
        public readonly float   $price,
        public readonly int     $stockQty,
        public readonly int     $lowStockThreshold,
        public readonly bool    $isActive,
        public readonly ?int    $categoryId,
    ) {}

    public static function fromRequest(ServerRequestInterface $request): self
    {
        $d = (array)$request->getParsedBody();
        return new self(
            name:              trim($d['name'] ?? ''),
            slug:              trim($d['slug'] ?? ''),
            price:             (float)($d['price'] ?? 0),
            stockQty:          (int)($d['stock_qty'] ?? 0),
            lowStockThreshold: (int)($d['low_stock_threshold'] ?? 5),
            isActive:          isset($d['is_active']),
            categoryId:        !empty($d['category_id']) ? (int)$d['category_id'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'name'                => $this->name,
            'slug'                => $this->slug,
            'price'               => $this->price,
            'stock_qty'           => $this->stockQty,
            'low_stock_threshold' => $this->lowStockThreshold,
            'is_active'           => (int)$this->isActive,
            'category_id'         => $this->categoryId,
        ];
    }
}
```

---

## Enums

PHP 8.1 backed enums are used for any column with a fixed value set.

```php
// src/Enum/OrderStatus.php
enum OrderStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Shipped    = 'shipped';
    case Delivered  = 'delivered';
    case Cancelled  = 'cancelled';

    public function label(): string   { return ucfirst($this->value); }
    public function badgeClass(): string { /* Tailwind class */ }
    public static function values(): array { return array_column(self::cases(), 'value'); }
}

// Parsing from HTTP input — null-safe
$status = OrderStatus::tryFrom($data['status'] ?? '') ?? OrderStatus::Pending;
```

Register enums in Actions or Commands via `tryFrom()` — never trust raw strings past the HTTP layer.

---

## Events & Listeners (PSR-14)

### Defining an event

```php
// src/Event/OrderStatusChangedEvent.php
final class OrderStatusChangedEvent
{
    public function __construct(
        public readonly int         $orderId,
        public readonly OrderStatus $oldStatus,
        public readonly OrderStatus $newStatus,
        public readonly ?string     $notes = null,
    ) {}
}
```

### Writing a listener

```php
// src/Listener/LogOrderStatusChangeListener.php
class LogOrderStatusChangeListener
{
    public function __invoke(OrderStatusChangedEvent $event): void
    {
        error_log(sprintf(
            'Order #%d status changed: %s → %s',
            $event->orderId,
            $event->oldStatus->label(),
            $event->newStatus->label(),
        ));
    }
}
```

### Registering in the container

```php
// config/ioc.php
ListenerProvider::class => function (ContainerInterface $c) {
    $provider = new ListenerProvider();

    $provider->listen(
        LowStockEvent::class,
        new CreateLowStockNotificationListener($c->get(NotificationRepository::class))
    );

    $provider->listen(
        OrderStatusChangedEvent::class,
        new LogOrderStatusChangeListener()
    );

    return $provider;
},
```

### Dispatching

```php
$this->events->dispatch(new OrderStatusChangedEvent(
    orderId:   $id,
    oldStatus: OrderStatus::from($old),
    newStatus: $cmd->status,
    notes:     $cmd->notes,
));
```

> Listeners are called in registration order. In DEV_MODE, exceptions in listeners are re-thrown. In production they are caught and logged.

---

## Authentication

Authentication is handled by **[delight-im/PHP-Auth](https://github.com/delight-im/PHP-Auth)**.

```php
// Login
try {
    $auth->login($email, $password);
} catch (\Delight\Auth\InvalidEmailException) { … }
  catch (\Delight\Auth\InvalidPasswordException) { … }
  catch (\Delight\Auth\TooManyRequestsException) { … }

// Register (auto-confirm — no email verification)
$userId = $auth->admin()->createUser($email, $password, $username);

// Check
$auth->isLoggedIn();    // bool
$auth->getUserId();     // int|null
$auth->getUsername();   // string|null

// Logout
$auth->logOut();
```

### Auth middleware

```php
// src/Middleware/AuthMiddleware.php
class AuthMiddleware
{
    public function __construct(private readonly Auth $auth) {}

    public function __invoke($request, $handler): ResponseInterface
    {
        if (!$this->auth->isLoggedIn()) {
            return (new Response())
                ->withHeader('Location', BASE_URL . '/auth/login')
                ->withStatus(302);
        }
        return $handler->handle($request);
    }
}
```

Apply it to any route group:

```php
$app->group('', function ($group) { … })->add(AuthMiddleware::class);
```

### Required database tables

Run the migration from `db/migrations/` — it creates `users`, `users_confirmations`, `users_remembered`, `users_resets`, and `users_throttling`.

---

## Views — Twig

Templates live in `ui/`. The Twig environment is created in `config/ioc.php` with two extensions:

| Extension | Source | Provides |
|---|---|---|
| `Core\Responder\TwigViewExtension` | core | `base_url()`, `flash($key)` |
| `App\Lib\ViewExtension` | src | `currentUser()`, app-specific helpers |

### Rendering from an Action

```php
// Plain view
return $this->res->withView($response, 'products/index.twig', ['products' => $products]);

// With flash
return $this->res->withView($response, 'products/index.twig', [], ['success' => 'Saved!']);

// Redirect
return $this->res->withRedirect($response, BASE_URL . '/products', ['success' => 'Created.']);

// JSON
return $this->res->withJson($response, ['ok' => true, 'data' => $rows]);
```

### Twig template example

```twig
{# ui/products/index.twig #}
{% extends 'layouts/app.twig' %}

{% block title %}Products{% endblock %}

{% block content %}
    {% for msg in flash('success') %}
        <div class="alert-success">{{ msg }}</div>
    {% endfor %}

    <a href="{{ base_url() }}/products/create">New product</a>

    {% for product in products %}
        <p>{{ product.name }} — R{{ product.price }}</p>
    {% endfor %}
{% endblock %}
```

### Debug extension

In dev mode, the Twig `{% dump %}` tag and `|dump` filter are available (from `Twig\Extension\DebugExtension`).

---

## Flash Messages

Flash messages are stored in the session for exactly one request.

```php
// Writing (from Respond helper — preferred)
$this->res->withRedirect($response, BASE_URL . '/products', ['success' => 'Product saved.']);
$this->res->withRedirect($response, BASE_URL . '/products', ['error'   => 'Save failed.']);

// Reading in Twig
{% for msg in flash('success') %}…{% endfor %}
{% for msg in flash('error')   %}…{% endfor %}
```

Supported keys: `success`, `error`, `warning`, `info` — read with `flash('key')`.

---

## Request Validation

`Core\Http\RequestValidator` wraps Valitron and returns a `Result`.

```php
use Core\Http\RequestValidator;

$result = RequestValidator::validate(
    data: (array)$request->getParsedBody(),
    rules: [
        'name'  => [['required'], ['lengthMax', 255]],
        'price' => [['required'], ['numeric'], ['min', 0.01]],
        'slug'  => [['required'], ['slug']],
    ],
    labels: ['name' => 'Product name', 'price' => 'Price']
);

if ($result->isFail()) {
    return $this->res->withView($response, 'products/create.twig', [
        'errors' => $result->errors(),  // ['name' => 'Name is required', …]
    ]);
}
```

---

## Migrations — Phinx

Phinx is in `require-dev`. Configuration is in `phinx.php` (reads DB credentials from `.env`).

```bash
# Create a new migration
vendor/bin/phinx create CreateOrdersTable

# Run migrations
vendor/bin/phinx migrate

# Rollback last batch
vendor/bin/phinx rollback

# Status
vendor/bin/phinx status
```

### Migration example

```php
// db/migrations/20260101120000_create_orders.php
use Phinx\Migration\AbstractMigration;

final class CreateOrders extends AbstractMigration
{
    public function up(): void
    {
        $this->execute("
            CREATE TABLE `orders` (
                `id`         int unsigned NOT NULL AUTO_INCREMENT,
                `customer_id` int unsigned NOT NULL,
                `status`     enum('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
                `total`      decimal(10,2) NOT NULL DEFAULT '0.00',
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `customer_id` (`customer_id`),
                CONSTRAINT `fk_order_customer`
                    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS `orders`');
    }
}
```

---

## RBAC — Casbin

The scaffold ships with [Casbin](https://casbin.org) for role-based access control.

### Model (`rbac_model.conf`)

```ini
[request_definition]
r = sub, obj, act

[policy_definition]
p = sub, obj, act

[role_definition]
g = _, _

[policy_effect]
e = some(where (p.eft == allow))

[matchers]
m = g(r.sub, p.sub) && r.obj == p.obj && r.act == p.act
```

### Policy (`config/policy.php`)

```php
return [
    ['p', 'admin',  'products', 'write'],
    ['p', 'admin',  'products', 'delete'],
    ['p', 'staff',  'products', 'write'],
    ['p', 'viewer', 'products', 'read'],
    ['g', 'admin',  'staff'],     // admin inherits staff permissions
];
```

The policy CSV is regenerated on each boot (cached in session). Check permissions in an Action:

```php
if (!$enforcer->enforce($userRole, 'products', 'delete')) {
    return $this->res->withRedirect($response, BASE_URL . '/products', ['error' => 'Not authorised.']);
}
```

In Twig, use `canView('admin')` (from `ViewExtension`) to conditionally render UI elements.

---

## Error Handling — Tracy

[Tracy Debugger](https://tracy.nette.org) handles errors and exceptions.

| Mode | Behaviour |
|---|---|
| `DEV_MODE = true` | Full stack trace in browser with inspector panel |
| `DEV_MODE = false` | Friendly error page; full trace written to `logs/error/` |

Configured in `config/boot.php`:

```php
if (DEV_MODE) {
    \Tracy\Debugger::enable(\Tracy\Debugger::DEVELOPMENT);
    \Tracy\Debugger::$strictMode = E_ALL & ~E_DEPRECATED;
} else {
    \Tracy\Debugger::enable(\Tracy\Debugger::PRODUCTION, ERR_LOG_DIR);
}
```

Use `\Tracy\Debugger::barDump($value)` in dev to inspect variables in the debug bar without interrupting the request.

---

## Core Package

The `core/` directory is also published as a standalone Composer library at **[romeoza/slim-scaffold-core](https://github.com/romeoza/slim-scaffold-core)**. You can use it in any Slim 4 project:

```bash
composer require romeoza/slim-scaffold-core
```

See [core/README.md](core/README.md) for the core package's own documentation.

---

## Todo App Reference

A fully functional **to-do application** built on this scaffold is available at `../todo/`. It demonstrates every pattern in action:

| Pattern | Where |
|---|---|
| ADR Actions | `src/Action/{Auth,Dashboard,Task,Category}/` |
| Repository + Result | `src/Repository/{Task,Category}Repository.php` |
| CQRS read model | `src/Repository/Query/DashboardStatsQuery.php` |
| Service layer | `src/Service/TaskService.php` |
| PHP 8.1 Enums | `src/Enum/{TaskStatus,Priority}.php` |
| Commands / DTOs | `src/Command/{Task,Category}Command.php` |
| delight-im/auth | `src/Action/Auth/LoginAction.php` |
| Tailwind CDN + ECharts | `ui/dashboard/index.twig` |

---

## Publishing to Packagist

To enable `composer create-project romeoza/slim-scaffold` for everyone:

1. **Tag a release** on GitHub:
   ```bash
   git tag v1.0.0
   git push origin v1.0.0
   ```

2. **Register on [Packagist](https://packagist.org)**:
   - Sign in → "Submit" → paste `https://github.com/romeoza/slim-scaffold`
   - Enable the GitHub webhook so Packagist auto-updates on push

3. **Do the same for the core**:
   - Push `core/` contents to `https://github.com/romeoza/slim-scaffold-core`
   - Tag `v1.0.0` and register on Packagist as `romeoza/slim-scaffold-core`

4. **Verify installation**:
   ```bash
   composer create-project romeoza/slim-scaffold test-install
   ```

Until the packages are on Packagist, you can install directly from GitHub:

```bash
composer create-project romeoza/slim-scaffold my-app \
  --repository='{"type":"vcs","url":"https://github.com/romeoza/slim-scaffold.git"}' \
  --stability=dev
```

---

## Roadmap

- [ ] Publish `romeoza/slim-scaffold-core` to Packagist
- [ ] Publish `romeoza/slim-scaffold` to Packagist
- [ ] PHPUnit test stubs for Actions and Repositories
- [ ] Artisan-style CLI (`bin/slimbase make:action`, `make:repository`, …)
- [ ] Optional SQLite adapter for `DataStore`
- [ ] GitHub Actions CI (lint + test)
- [ ] Docker / `compose.yml` for zero-config local dev

---

## License

MIT © [romeoza](https://github.com/romeoza)
