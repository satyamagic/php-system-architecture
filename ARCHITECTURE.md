# Project Structure

```
php-system-architecture/
├── README.md                    # Comprehensive project documentation
├── composer.json                # Dependency management and PSR-4 autoloading
├── demo.sh                      # API demonstration script
├── .gitignore                   # Git ignore rules
│
├── config/                      # Configuration files
│   ├── app.php                  # Application configuration (version controlled)
│   ├── env.php                  # Environment configuration (NOT in git)
│   └── env.example.php          # Environment configuration template
│
├── public/                      # Web server document root
│   └── index.php                # Front controller (application entry point)
│
├── src/                         # Application source code
│   ├── Domain/                  # Domain layer (pure business logic)
│   │   └── Order/
│   │       ├── Order.php        # Order entity with business rules
│   │       └── OrderRepository.php  # Repository interface (contract)
│   │
│   ├── Application/             # Application layer (use cases)
│   │   └── Order/
│   │       └── OrderService.php # Order application service
│   │
│   └── Infrastructure/          # Infrastructure layer (implementations)
│       ├── Http/                # HTTP abstractions
│       │   ├── Kernel.php       # Application kernel and routing
│       │   ├── Request.php      # HTTP request wrapper
│       │   └── Response.php     # HTTP response builder
│       ├── Logging/             # Logging infrastructure
│       │   └── Logger.php       # Simple file logger
│       └── Persistence/         # Data persistence
│           └── InMemoryOrderRepository.php  # In-memory implementation
│
├── storage/                     # Application storage
│   └── logs/                    # Log files
│       ├── .gitkeep             # Keep directory in git
│       └── app.log              # Application log (generated)
│
├── tests/                       # Test suite
│   └── OrderTest.php            # Comprehensive test examples
│
└── vendor/                      # Composer dependencies (not in git)
    └── autoload.php             # Composer autoloader
```

## Layer Responsibilities

### Domain Layer (`src/Domain/`)
**Pure business logic with zero infrastructure dependencies**

- Contains entities, value objects, domain services
- Defines repository interfaces (contracts)
- Enforces business rules and invariants
- Framework and infrastructure agnostic
- Most important and protected layer

**Example:** Order entity validates email, enforces positive amounts, controls status transitions

### Application Layer (`src/Application/`)
**Orchestrates use cases and coordinates between layers**

- Implements application services
- Coordinates domain operations
- Manages transaction boundaries
- Transforms data between layers
- No business logic (delegates to domain)

**Example:** OrderService creates orders, coordinates repository operations, calculates statistics

### Infrastructure Layer (`src/Infrastructure/`)
**Implements technical details and external concerns**

- HTTP request/response handling
- Database implementations
- File system operations
- External API clients
- Logging, caching, queuing
- Framework-specific code

**Example:** InMemoryOrderRepository implements OrderRepository interface, Kernel handles routing

### Public Layer (`public/`)
**Application entry point**

- Front controller pattern
- Web server document root
- Bootstraps application
- Wires dependencies
- Minimal code

## Dependency Flow

```
┌─────────────────────────────────────────────┐
│           Public/Entry Point                │
│         (public/index.php)                  │
└─────────────────┬───────────────────────────┘
                  │ bootstraps
                  ▼
┌─────────────────────────────────────────────┐
│         Infrastructure Layer                │
│  (HTTP, Persistence, Logging)              │
└─────────────────┬───────────────────────────┘
                  │ implements & uses
                  ▼
┌─────────────────────────────────────────────┐
│         Application Layer                   │
│       (Use Cases, Services)                 │
└─────────────────┬───────────────────────────┘
                  │ uses
                  ▼
┌─────────────────────────────────────────────┐
│           Domain Layer                      │
│  (Entities, Value Objects, Interfaces)     │
└─────────────────────────────────────────────┘
```

**Key Principle:** Dependencies point inward. Domain has no dependencies. Infrastructure depends on everything.

## Key Files Explained

### `public/index.php`
- Single entry point for all HTTP requests
- Loads configuration
- Sets up error handling
- Manually wires all dependencies (no DI container)
- Creates Request, processes through Kernel, sends Response

### `src/Infrastructure/Http/Kernel.php`
- Routes requests to handlers
- Centralized error handling
- Defines all HTTP endpoints
- Coordinates application services
- Returns HTTP responses

### `src/Domain/Order/Order.php`
- Core business entity
- Self-validating (constructor throws on invalid data)
- Enforces business rules (status transitions)
- No knowledge of HTTP, databases, or frameworks
- Pure PHP with business logic only

### `src/Application/Order/OrderService.php`
- Implements order-related use cases
- Coordinates domain objects and repositories
- Handles application-level concerns
- Does NOT contain business rules (delegates to domain)

### `config/app.php` vs `config/env.php`
- `app.php`: Version-controlled, shared configuration
- `env.php`: Environment-specific, NEVER committed to git
- Separation enables different configs per environment

## Testing Strategy

### Unit Tests (Domain Layer)
```php
$order = new Order('ORD-001', 'test@example.com', 99.99);
assert($order->getAmount() === 99.99);
```
Fast, isolated, no dependencies

### Integration Tests (Application Layer)
```php
$service = new OrderService($mockRepository);
$order = $service->createOrder('test@example.com', 99.99);
```
Test use case orchestration with mocked dependencies

### System Tests (Full Stack)
```bash
curl -X POST http://localhost:8000/orders/create \
  -d '{"email":"test@example.com","amount":99.99}'
```
Test complete request flow

## Running the Application

### Start Development Server
```bash
php -S localhost:8000 -t public
```

### Run Tests
```bash
php tests/OrderTest.php
```

### Run Demo
```bash
./demo.sh
```

### API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/` | Home page with documentation |
| GET | `/orders` | List all orders |
| GET | `/orders/{id}` | Get specific order |
| POST | `/orders/create` | Create new order |
| POST | `/orders/{id}/confirm` | Confirm order |
| POST | `/orders/{id}/cancel` | Cancel order |
| DELETE | `/orders/{id}` | Delete order |
| GET | `/stats/revenue` | Revenue statistics |

## Architecture Principles Applied

1. **Separation of Concerns**: Each layer has distinct responsibility
2. **Dependency Inversion**: Domain defines interfaces, infrastructure implements
3. **Single Responsibility**: Each class has one clear purpose
4. **Open/Closed**: Easy to extend with new implementations
5. **Explicit Dependencies**: Manual DI shows true dependency graph
6. **Framework Independence**: Can swap infrastructure without changing domain

## Production Considerations

This is a reference implementation. Production systems need:

- Database persistence (MySQL, PostgreSQL)
- Authentication & authorization
- Request validation middleware
- Rate limiting
- CORS configuration
- API versioning
- Comprehensive logging (Monolog, Sentry)
- Monitoring (Datadog, New Relic)
- Caching (Redis, Memcached)
- Queue processing (RabbitMQ, SQS)
- Database migrations
- CI/CD pipeline
- Environment-based configuration
- Security hardening

## Extending This System

### Add New Entity
1. Create entity in `src/Domain/NewEntity/`
2. Define repository interface
3. Create application service in `src/Application/NewEntity/`
4. Implement infrastructure in `src/Infrastructure/Persistence/`
5. Add routes in Kernel
6. Wire dependencies in `public/index.php`

### Integrate Database
1. Add PDO connection in `public/index.php`
2. Create `MysqlOrderRepository` implementing `OrderRepository`
3. Replace `InMemoryOrderRepository` with `MysqlOrderRepository`
4. No changes to domain or application layers required

### Add Middleware
1. Create middleware abstraction in `src/Infrastructure/Http/`
2. Chain middleware in Kernel before routing
3. Support authentication, logging, CORS, etc.

---

**Remember:** Architecture is about making the right trade-offs for your specific context. This skeleton demonstrates principles; adapt it to your needs.
