# slim-scaffold-core

> Core ADR framework layer for [Slimbase](https://github.com/romeoza/slim-scaffold) — QueryBuilder, Repository, Result, PSR-14 EventDispatcher, RequestValidator, and Twig helpers.

This package is the reusable engine underneath the Slimbase scaffold. It provides the data-layer abstraction, domain helpers, and HTTP utilities that every Slimbase application inherits. You rarely interact with this package directly; the scaffold wires it together automatically.

---

## Contents

- [Installation](#installation)
- [Namespace Map](#namespace-map)
- [Data Layer](#data-layer)
  - [DataStore Interface](#datastore-interface)
  - [SQLDatabase](#sqldatabase)
  - [QueryBuilder API](#querybuilder-api)
  - [Repository Base](#repository-base)
- [Result Type](#result-type)
- [Events (PSR-14)](#events-psr-14)
  - [ListenerProvider](#listenerprovider)
  - [EventDispatcher](#eventdispatcher)
  - [EventInterface](#eventinterface)
- [HTTP Utilities](#http-utilities)
  - [RequestValidator](#requestvalidator)
- [Responder Layer](#responder-layer)
  - [ViewResponse](#viewresponse)
  - [TwigViewExtension](#twigviewextension)
- [Session & Flash](#session--flash)
  - [Session](#session)
  - [FlashMessage](#flashmessage)
- [Adapters (Contracts)](#adapters-contracts)
- [PSR-14 Interfaces](#psr-14-interfaces)
- [Design Decisions](#design-decisions)

---

## Installation

This package is bundled as `core/` inside the [slim-scaffold](https://github.com/romeoza/slim-scaffold) skeleton. It is autoloaded directly — no separate `composer require` is needed for normal project use.

When publishing to Packagist as a standalone library:

```bash
composer require romeoza/slim-scaffold-core
```

### Requirements

| Dependency | Version |
|------------|---------|
| PHP | >= 8.1 |
| catfan/medoo | ^2.1 |
| slim/twig-view | ^3.2 |
| psr/container | ^1.0 \|\| ^2.0 |

---

## Namespace Map

| Namespace | Path | Contents |
|-----------|------|----------|
| `Core\Adapters` | `src/Adapters/` | `DataStore` interface, `Service` interface |
| `Core\Backend` | `src/Backend/` | `SQLDatabase` (Medoo adapter) |
| `Core\Domain` | `src/Domain/` | `Repository` abstract base |
| `Core\Event` | `src/Event/` | `EventDispatcher`, `ListenerProvider`, `EventInterface` |
| `Core\Http` | `src/Http/` | `RequestValidator` |
| `Core\Query` | `src/Query/` | `QueryBuilder`, `QueryBuilderInterface` |
| `Core\Responder` | `src/Responder/` | `ViewResponse`, `TwigViewExtension`, `Responder` |
| `Core\Utils` | `src/Utils/` | `Session`, `FlashMessage` |
| `Core` | `src/` | `Result` |
| `Psr\EventDispatcher` | `src/Psr/EventDispatcher/` | PSR-14 interfaces (bundled) |

---

## Data Layer

The data layer follows a strict three-tier stack:

```
Core\Adapters\DataStore          ← interface (repositories depend on this)
        ↓
Core\Backend\SQLDatabase         ← concrete Medoo adapter
        ↓
Core\Domain\Repository           ← abstract base (feature repos extend this)
        ↓
Your feature repositories        ← e.g. ProductRepository, OrderRepository
```

The key invariant: **repositories never touch Medoo directly**. They work through `DataStore` → `QueryBuilder`. Swap `SQLDatabase` with any other `DataStore` implementation and repositories keep working unchanged.

---

### DataStore Interface

**`Core\Adapters\DataStore`**

```php
interface DataStore
{
    public function store(string $table): QueryBuilderInterface;
}
```

`store()` returns a fresh, isolated `QueryBuilder` for every call. State from one query never bleeds into the next. Pass an empty string when using `raw()` + `execute()` without a table context.

---

### SQLDatabase

**`Core\Backend\SQLDatabase`**

The production `DataStore` implementation backed by [Medoo](https://medoo.in/).

```php
final class SQLDatabase implements DataStore
{
    public function __construct(private readonly Medoo $medoo) {}

    public function store(string $table): QueryBuilderInterface
    {
        return new QueryBuilder($this->medoo, $table);
    }
}
```

Bind it in your DI container (`ioc.php`):

```php
DataStore::class => fn(Container $c) => $c->get(SQLDatabase::class),
```

---

### QueryBuilder API

**`Core\Query\QueryBuilder`**

A stateful, per-query builder. Every `store()` call produces a new instance — no `reset()` needed. The builder is split into **chain methods** (return `$this`) and **terminal methods** (execute the query).

#### Chain Methods

| Method | Purpose |
|--------|---------|
| `choose(array $columns)` | SELECT specific columns |
| `filter(array $where)` | WHERE clause |
| `withJoin(array $join)` | JOIN definition (Medoo join syntax) |
| `values(array $data)` | Data for INSERT |
| `exceptIf(array $cond)` | Skip INSERT if this condition already exists |
| `thenUpdate(array $values)` | Combined with `exceptIf()` — upsert on duplicate |
| `set(array $values)` | Data for UPDATE |
| `identifiedBy(array $where)` | WHERE clause for UPDATE |
| `raw(string $sql)` | Raw SQL string for `execute()` |

#### Terminal Methods

| Method | Returns | Description |
|--------|---------|-------------|
| `read()` | `array` | Executes SELECT, returns all matching rows |
| `save()` | `bool` | INSERT (with optional duplicate check / upsert) |
| `update()` | `bool` | UPDATE — requires prior `set()` + `identifiedBy()` |
| `delete(array $where)` | `bool` | DELETE with inline WHERE |
| `has(array $where)` | `bool` | EXISTS check |
| `execute()` | `array` | Executes a raw SQL string, returns all rows |

#### Diagnostic Methods

| Method | Returns | Description |
|--------|---------|-------------|
| `getQuery()` | `string` | Last executed SQL (from Medoo) |
| `getError()` | `string` | Last PDO error message, or `''` |

#### Usage Examples

```php
// SELECT all columns
$rows = $this->db->store('products')->read();

// SELECT specific columns with WHERE
$rows = $this->db->store('products')
    ->choose(['id', 'name', 'price'])
    ->filter(['is_active' => 1, 'category_id' => 3])
    ->read();

// INSERT
$ok = $this->db->store('products')
    ->values(['name' => 'Chakalaka', 'price' => 49.99])
    ->save();

// INSERT — skip if slug already exists
$ok = $this->db->store('products')
    ->values(['name' => 'Chakalaka', 'slug' => 'chakalaka'])
    ->exceptIf(['slug' => 'chakalaka'])
    ->save();

// INSERT — upsert: update if slug exists, insert otherwise
$ok = $this->db->store('products')
    ->values(['name' => 'Chakalaka', 'slug' => 'chakalaka', 'price' => 49.99])
    ->exceptIf(['slug' => 'chakalaka'])
    ->thenUpdate(['price' => 49.99])
    ->save();

// UPDATE
$ok = $this->db->store('products')
    ->set(['stock_qty' => 10, 'updated_at' => date('Y-m-d H:i:s')])
    ->identifiedBy(['id' => 42])
    ->update();

// DELETE
$ok = $this->db->store('products')->delete(['id' => 42]);

// EXISTS
$exists = $this->db->store('products')->has(['slug' => 'chakalaka']);

// JOIN (Medoo join array syntax)
$rows = $this->db->store('orders')
    ->withJoin([
        '[><]order_items' => ['orders.id' => 'order_id'],
    ])
    ->choose([
        'orders.id',
        'orders.total',
        'order_items.product_id',
    ])
    ->filter(['orders.status' => 'pending'])
    ->read();

// Raw SQL
$rows = $this->db->store('')
    ->raw('SELECT p.name, SUM(oi.quantity) AS sold
           FROM order_items oi
           JOIN products p ON p.id = oi.product_id
           GROUP BY p.id
           ORDER BY sold DESC
           LIMIT 10')
    ->execute();
```

#### Error Handling

In **dev mode** (`DEV_MODE` constant is `true`) any SQL error throws a `RuntimeException` immediately with the error message and the last executed SQL — stack traces surface instantly.

In **production** errors are captured silently. Check `getError()` after a terminal method if you need to inspect failures:

```php
$ok = $this->db->store('products')
    ->set(['price' => -1])
    ->identifiedBy(['id' => $id])
    ->update();

if (!$ok) {
    $err = $this->db->store('products')->getError(); // check what went wrong
}
```

---

### Repository Base

**`Core\Domain\Repository`**

All feature repositories extend this class. It receives a `DataStore` via constructor injection and exposes convenience helpers for the most common single-table read patterns.

```php
abstract class Repository
{
    protected DataStore $db;

    public function __construct(DataStore $store)
    {
        $this->db = $store;
    }

    // SELECT * FROM $table
    protected function fetch(string $table): array;

    // SELECT * FROM $table WHERE $where
    protected function fetchWhere(string $table, array $where): array;

    // SELECT $columns FROM $table
    protected function fetchColumns(string $table, array $columns): array;

    // SELECT $columns FROM $table WHERE $where
    protected function fetchColumnsWhere(string $table, array $columns, array $where): array;

    // First matching row, or null if not found
    protected function fetchOne(string $table, array $where): ?array;
}
```

#### Writing a Feature Repository

```php
namespace App\Repository;

use Core\Domain\Repository;
use Core\Result;

final class ProductRepository extends Repository
{
    private const TABLE = 'products';

    public function all(): array
    {
        return $this->fetch(self::TABLE);
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne(self::TABLE, ['id' => $id]);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->fetchOne(self::TABLE, ['slug' => $slug]);
    }

    public function active(): array
    {
        return $this->fetchWhere(self::TABLE, ['is_active' => 1]);
    }

    public function create(array $data): bool
    {
        return $this->db->store(self::TABLE)
            ->values($data)
            ->exceptIf(['slug' => $data['slug']])
            ->save();
    }

    public function updateStock(int $id, int $qty): bool
    {
        return $this->db->store(self::TABLE)
            ->set(['stock_qty' => $qty])
            ->identifiedBy(['id' => $id])
            ->update();
    }
}
```

**Rules:**
1. Always extend `Core\Domain\Repository`
2. Inject `Core\Adapters\DataStore` (never `SQLDatabase` or `Medoo`)
3. Use `fetchOne()` for single-record lookups — returns `?array` so callers can distinguish "not found" from "found"
4. Use `$this->db->store(...)` for anything beyond the helper methods (joins, aggregates, raw SQL)

#### CQRS Read Models

For complex read-only queries (dashboards, reports), skip `Repository` entirely and work directly with `DataStore`:

```php
final class DashboardStatsQuery
{
    public function __construct(private readonly DataStore $db) {}

    public function revenueThisMonth(): float
    {
        $rows = $this->db->store('')
            ->raw("SELECT COALESCE(SUM(total), 0) AS rev
                   FROM orders
                   WHERE MONTH(created_at) = MONTH(NOW())
                     AND payment_status = 'paid'")
            ->execute();

        return (float)($rows[0]['rev'] ?? 0.0);
    }
}
```

---

## Result Type

**`Core\Result`**

A lightweight Result / Either type. Services and repositories return `Result` instead of raw booleans so callers always know *why* something failed, not just *that* it failed.

```php
// In a service:
return Result::ok($product);          // success with a value
return Result::ok();                  // success, no value
return Result::fail('Slug taken.');   // single error string
return Result::fail(['Name required', 'Price must be > 0']); // multiple errors
```

```php
// In an Action:
$result = $this->productService->create($cmd);

if ($result->isFail()) {
    return $this->res->viewData($response, 'product/form.twig', [
        'errors' => $result->errors(),  // string[]
    ]);
}

$id    = $result->value['id'];         // payload carried by ok()
$flash = $result->errorMessage();      // first error as a plain string
```

### API

| Method | Returns | Description |
|--------|---------|-------------|
| `Result::ok(mixed $value = null)` | `Result` | Successful result, optionally with a payload |
| `Result::fail(string\|array $error)` | `Result` | Failed result with one or more error messages |
| `isOk()` | `bool` | True on success |
| `isFail()` | `bool` | True on failure |
| `errors()` | `string[]` | All errors as a flat array (empty on success) |
| `errorMessage()` | `string` | All errors joined as a single string (empty on success) |
| `$result->value` | `mixed` | Payload passed to `ok()` — `null` on failure |

---

## Events (PSR-14)

The event system is PSR-14 compatible and implemented entirely within this package. The three PSR-14 interfaces are bundled locally under `Core\Psr\EventDispatcher\` — no external `psr/event-dispatcher` package is required.

### ListenerProvider

**`Core\Event\ListenerProvider`**

An in-memory listener registry. Register listeners in `ioc.php` when building the container.

```php
// ioc.php
$provider = new ListenerProvider();

$provider->listen(
    LowStockEvent::class,
    new CreateLowStockNotificationListener($notificationRepo)
);

$provider->listen(
    OrderStatusChangedEvent::class,
    new SendStatusEmailListener($mailer)
);
```

Any callable is a valid listener — closures, invokable classes, or `[object, 'method']` arrays.

```php
$provider->listen(UserRegisteredEvent::class, function (UserRegisteredEvent $e): void {
    // handle inline
});
```

Listener lookup is by **exact class name** — no inheritance walk.

### EventDispatcher

**`Core\Event\EventDispatcher`**

Dispatches events to all registered listeners in order. Implements `Psr\EventDispatcher\EventDispatcherInterface`.

```php
final class EventDispatcher implements EventDispatcherInterface
{
    public function dispatch(object $event): object;
}
```

Inject it into any service that needs to fire events:

```php
final class ProductService
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly EventDispatcher   $events,
    ) {}

    public function updateStock(int $id, int $qty): Result
    {
        $ok = $this->products->updateStock($id, $qty);
        if (!$ok) return Result::fail('Stock update failed.');

        $product = $this->products->findById($id);
        if ($qty <= $product['low_stock_threshold']) {
            $this->events->dispatch(new LowStockEvent($id, $product['name'], $qty));
        }

        return Result::ok();
    }
}
```

**Propagation** — if the event implements `StoppableEventInterface` and `isPropagationStopped()` returns true, remaining listeners are skipped.

**Error isolation** — listener exceptions are caught. In dev mode (`DEV_MODE = true`) they re-throw immediately so problems surface. In production they are logged via `error_log()` and the next listener continues.

### EventInterface

**`Core\Event\EventInterface`**

An optional marker interface you can apply to your event classes for type safety. It is not required by the dispatcher.

#### Writing an Event

```php
namespace App\Event;

use Core\Event\EventInterface;

final class LowStockEvent implements EventInterface
{
    public function __construct(
        public readonly int    $productId,
        public readonly string $productName,
        public readonly int    $currentStock,
        public readonly int    $threshold,
    ) {}
}
```

#### Writing a Listener

```php
namespace App\Listener;

use App\Event\LowStockEvent;
use App\Repository\NotificationRepository;

final class CreateLowStockNotificationListener
{
    public function __construct(private readonly NotificationRepository $notifications) {}

    public function __invoke(LowStockEvent $event): void
    {
        $this->notifications->create([
            'type'       => 'low_stock',
            'message'    => "{$event->productName} is low on stock ({$event->currentStock} remaining).",
            'is_read'    => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
```

---

## HTTP Utilities

### RequestValidator

**`Core\Http\RequestValidator`**

A thin static wrapper around [Valitron](https://github.com/vlucas/valitron) that returns a `Result` instead of a boolean.

```php
use Core\Http\RequestValidator;

$result = RequestValidator::validate(
    data:   (array)$request->getParsedBody(),
    rules:  [
        'name'  => [['required'], ['lengthMax', 200]],
        'price' => [['required'], ['numeric'], ['min', 0.01]],
        'slug'  => [['required'], ['slug'], ['lengthMax', 100]],
    ],
    labels: [
        'name'  => 'Product name',
        'price' => 'Price (ZAR)',
        'slug'  => 'URL slug',
    ]
);

if ($result->isFail()) {
    return $this->res->viewData($response, 'product/form.twig', [
        'errors' => $result->errors(),
        'input'  => $request->getParsedBody(),
    ]);
}

// $result->value holds the original validated $data array
$validData = $result->value;
```

#### Rule Syntax

Rules are Valitron-native. Each field maps to a list of rule arrays where the first element is the rule name and subsequent elements are parameters:

```php
'rules' => [
    'email'    => [['required'], ['email']],
    'password' => [['required'], ['lengthMin', 8]],
    'role'     => [['required'], ['in', ['admin', 'staff', 'viewer']]],
    'price'    => [['required'], ['numeric'], ['min', 0.01], ['max', 999999]],
    'slug'     => [['regex', '/^[a-z0-9-]+$/']],
]
```

On success `$result->value` carries the original `$data` array. On failure `$result->errors()` returns a flat `string[]` of all error messages across all fields.

---

## Responder Layer

### ViewResponse

**`Core\Responder\ViewResponse`**

The primary HTTP responder. Wraps Slim's Twig view with convenience methods for redirects, view rendering, JSON responses, and named-route URL generation.

```php
// Render a view
return $this->res->view($response, 'product/list.twig');

// Render with data
return $this->res->viewData($response, 'product/form.twig', [
    'product'    => $product,
    'categories' => $categories,
]);

// Redirect to a URL
return $this->res->redirect($response, BASE_URL . '/products');

// Redirect with a flash message
return $this->res->redirect($response, BASE_URL . '/products', [
    'success' => 'Product created successfully.',
]);

// Redirect with error flash
return $this->res->redirect($response, BASE_URL . '/products/create', [
    'error' => 'Product name is required.',
]);

// JSON response
return $this->res->json($response, ['ok' => true, 'id' => $id]);

// Named route URL (no params)
$url = $this->res->getURLforRoute($request, 'products.index');

// Named route URL with params
$url = $this->res->getURLforRouteWithParams($request, 'products.edit', ['id' => 42]);
```

Inject `ViewResponse` into your Actions via the DI container. The scaffold registers it automatically.

### TwigViewExtension

**`Core\Responder\TwigViewExtension`**

Registers two global Twig functions that are available in every template:

| Function | Returns | Description |
|----------|---------|-------------|
| `base_url()` | `string` | The `BASE_URL` constant from `.env` |
| `flash('key')` | `string[]` | Flash messages for the given key (`success` or `error`) |

```twig
{# In any template #}
<a href="{{ base_url() }}/products">Products</a>

{% set errors = flash('error') %}
{% if errors %}
    {% for msg in errors %}
        <div class="alert alert-danger">{{ msg }}</div>
    {% endfor %}
{% endif %}

{% set success = flash('success') %}
{% if success %}
    <div class="alert alert-success">{{ success[0] }}</div>
{% endif %}
```

Register the extension when building the Twig instance in `ioc.php`:

```php
$twig->addExtension(new TwigViewExtension());
```

---

## Session & Flash

### Session

**`Core\Utils\Session`**

A thin static wrapper around PHP's native `$_SESSION`.

```php
Session::put('user_id', 42);           // $_SESSION['user_id'] = 42
$id = Session::get('user_id');         // returns value or null
$exists = Session::exists('user_id');  // bool
Session::delete('user_id');            // unset
Session::destroy();                    // session_destroy()
Session::regenerate();                 // session_regenerate_id()
```

#### Session Fingerprinting

Ties a session to the user-agent + a user ID to detect session hijacking:

```php
// After login — bind session to the user
Session::init($userId);

// On each authenticated request — verify the session is still valid
if (!Session::validate($userId)) {
    // session was invalidated, redirect to login
}
```

#### Inactivity Timeout

```php
// In middleware — log out after 30 minutes of inactivity
if (Session::SessionInActive()) {
    // user was logged out, redirect to login
}
```

### FlashMessage

**`Core\Utils\FlashMessage`**

Single-use messages stored in the session and cleared on first read. Built on top of `Session`. Requires the `FLASH_MSG_KEY` constant to be defined (the scaffold defines it in `boot.php`).

```php
// Write (replaces any existing flash)
FlashMessage::put(['success' => 'Product saved.']);
FlashMessage::put(['error'   => 'Something went wrong.']);
FlashMessage::put(['error'   => ['Name required', 'Price must be > 0']]);

// Read (does not clear — use via TwigViewExtension in templates)
$msg = FlashMessage::get();   // ['success' => '...'] or ['error' => '...']

// Check existence
if (FlashMessage::exists()) { ... }

// Clear manually
FlashMessage::clear();
```

In practice you never call `FlashMessage` directly in templates. Pass the key to the `flash()` Twig function instead — it reads and clears in one step.

---

## Adapters (Contracts)

### Service Interface

**`Core\Adapters\Service`**

An optional marker interface for application-layer services. Implementing it lets `Responder::action()` accept your service generically.

```php
namespace App\Service;

use Core\Adapters\Service;

final class ProductService implements Service { /* … */ }
```

---

## PSR-14 Interfaces

The three PSR-14 interfaces are bundled locally under `src/Psr/EventDispatcher/` to avoid Packagist SSL issues in restricted environments. They are identical to the official `psr/event-dispatcher` package:

| Interface | Description |
|-----------|-------------|
| `EventDispatcherInterface` | Contract for dispatching events |
| `ListenerProviderInterface` | Contract for returning listeners for an event |
| `StoppableEventInterface` | Optional: events that can stop propagation |

If you install the official `psr/event-dispatcher` package it takes precedence via Composer's autoloader. The bundled copies are a safe fallback.

---

## Design Decisions

### Why no active-record or magic methods?

The query builder is intentionally explicit. `filter(['id' => 1])` is more auditable than `where('id', 1)` or `find(1)`. Every query compiles to a clearly traceable Medoo call. This makes SQL review and debugging straightforward.

### Why `DataStore` instead of injecting `SQLDatabase` directly?

Repositories depend on the interface so the storage layer is swappable. In tests you can bind a `FakeDataStore` or an in-memory store without touching a single repository.

### Why bundle PSR-14 interfaces locally?

Some enterprise/school networks run antivirus proxies that perform SSL inspection. When Composer downloads from Packagist the MITM certificate fails verification, breaking `psr/event-dispatcher`. Bundling the three small interface files (< 30 lines total) eliminates the download entirely. You can remove them once the [PSR-14 package](https://packagist.org/packages/psr/event-dispatcher) installs correctly in your environment.

### Why is `QueryBuilder` stateful per-instance but factory-created?

Each `store()` call produces a fresh `QueryBuilder`. This gives you a fluent chain with no `reset()` trap — a common source of bugs in shared-instance builders where a previous call's `WHERE` clause bleeds into the next query.

### Why does `fetchOne()` return `?array` instead of `[]`?

An empty array is ambiguous: it could mean "no row found" or "a row with no columns". `null` unambiguously means "not found", which lets callers write `if ($product === null)` rather than `if (empty($product))`.

---

## Contributing

1. Fork [slim-scaffold-core](https://github.com/romeoza/slim-scaffold-core)
2. Create a feature branch: `git checkout -b feat/my-change`
3. Follow PSR-12 coding standards
4. All new classes in `src/`, tests in `tests/` (PHPUnit)
5. Open a pull request

---

## License

MIT — see [LICENSE](LICENSE).
