# PHP System Architecture

**Author:** Satya Nagara

## Overview

This repository demonstrates how production PHP systems should be architected, structured, and reasoned about. It showcases a framework-agnostic approach to building maintainable, testable, and scalable PHP applications using clean architecture principles.

The primary goal is to provide a reference implementation that:
- Separates business logic from infrastructure concerns
- Makes dependencies explicit and controllable
- Enables testing at every layer without coupling to frameworks
- Demonstrates patterns used in real-world production systems
- Serves as a foundation for building complex applications

This is not a framework, tutorial, or quick-start boilerplate. It's an architectural blueprint for engineers who need to understand how systems are designed and why certain decisions matter at scale.

## Architectural Principles

### Separation of Concerns
Each layer has a distinct responsibility and communicates through well-defined interfaces. Domain logic never depends on infrastructure details like databases, HTTP, or external services.

### Dependency Inversion
High-level business logic defines interfaces (contracts) that low-level implementations must satisfy. Dependencies point inward toward the domain, not outward toward implementation details.

### Testability
Every component can be tested in isolation. Business logic can be validated without touching databases, HTTP servers, or external APIs. Tests run fast and are deterministic.

### Explicit Boundaries
No magic. No hidden global state. Dependencies are injected manually, making the entire dependency graph visible and traceable. This clarity is essential for debugging production systems.

## Directory Structure

```
/public
  index.php              # Application entry point (front controller)
                         # Handles HTTP requests and bootstraps the system

/src
  /Domain                # Pure business logic - no dependencies on frameworks or infrastructure
    /Order               # Domain-specific bounded context
      Order.php          # Domain entity with business rules
      OrderRepository.php # Repository interface (contract)
  
  /Application           # Use cases and application services
    /Order               # Application-level order operations
      OrderService.php   # Orchestrates domain operations, coordinates repositories
  
  /Infrastructure        # Implementation details and external concerns
    /Http                # HTTP layer abstractions
      Request.php        # HTTP request wrapper
      Response.php       # HTTP response builder
      Kernel.php         # Request routing and application bootstrapping
    /Persistence         # Data storage implementations
      InMemoryOrderRepository.php  # Repository implementation (in-memory for demo)
    /Logging             # Logging infrastructure
      Logger.php         # Simple logging abstraction

/config                  # Configuration management
  app.php                # Application-level configuration
  env.php                # Environment-specific settings (gitignored in production)

/tests                   # Test suite
  OrderTest.php          # Example test demonstrating testing strategy

/composer.json           # Dependency management and PSR-4 autoloading
/README.md               # This file
```

## Request Lifecycle

Understanding how a request flows through the system:

1. **Entry Point** (`public/index.php`)
   - PHP receives HTTP request
   - Environment configuration loaded
   - Application configuration loaded
   - Kernel instantiated with dependencies

2. **Kernel Processing** (`Infrastructure/Http/Kernel.php`)
   - Request object created from PHP globals
   - Route matching performed
   - Dependencies manually wired (services, repositories)
   - Appropriate handler invoked

3. **Application Layer** (`Application/Order/OrderService.php`)
   - Use case executed (business operation)
   - Domain entities retrieved or created
   - Business rules enforced
   - Repository operations performed
   - Results returned

4. **Domain Layer** (`Domain/Order/Order.php`)
   - Pure business logic executed
   - Invariants maintained
   - Domain events (if needed) generated
   - No knowledge of HTTP, databases, or frameworks

5. **Response** (`Infrastructure/Http/Response.php`)
   - Result transformed into HTTP response
   - Headers set, status code determined
   - Response sent to client

## Dependency Management

This system uses **manual dependency injection** without a container library. This approach:

- Makes all dependencies explicit and traceable
- Eliminates "magic" autowiring that can obscure the dependency graph
- Simplifies debugging (no need to understand container internals)
- Reduces cognitive load for new team members
- Performs better (no reflection overhead)

Dependencies are wired in the `Kernel` class where the entire object graph is constructed. For larger systems, you can extract this into a dedicated factory or builder, but the principle remains: explicit is better than implicit.

### Trade-offs

**Pros:**
- Complete control and visibility
- No hidden dependencies or service locators
- Easy to reason about lifecycle and scope
- No framework lock-in

**Cons:**
- More boilerplate for large applications
- Manual updates when dependencies change
- Can become verbose (mitigated by factories)

For production systems with 50+ services, consider adopting a lightweight container, but always prefer explicit registration over autowiring.

## Configuration & Environment

Configuration is split into two layers:

### Application Configuration (`config/app.php`)
- Non-sensitive, version-controlled settings
- Feature flags, default values, constants
- Shared across all environments

### Environment Configuration (`config/env.php`)
- Environment-specific values (database credentials, API keys)
- **Never committed to version control**
- Loaded from `.env` file or environment variables
- Different per deployment environment (dev, staging, production)

### Security Considerations

1. Always use `env.php` or environment variables for secrets
2. Validate and sanitize configuration values
3. Fail fast if required configuration is missing
4. Never log sensitive configuration values

## Error Handling & Logging

### Error Handling Strategy

The system implements centralized error handling:

- **Development**: Detailed error messages, stack traces visible
- **Production**: Generic error messages, details logged securely
- PHP errors converted to exceptions for consistent handling
- Uncaught exceptions handled by global exception handler

### Logging

A simple `Logger` abstraction provides basic logging capabilities:

- File-based logging (easily replaceable with PSR-3 implementation)
- Log levels: error, warning, info, debug
- Structured log entries with timestamps and context
- Production systems should integrate with monitoring tools (Sentry, Datadog, etc.)

### Trade-offs

This implementation uses a minimal logging approach for transparency. Production systems typically need:
- Log rotation and retention policies
- Centralized log aggregation
- Structured logging (JSON format)
- Integration with APM tools
- Performance monitoring

Consider adopting Monolog (PSR-3) or a similar library for production deployments while keeping the abstraction layer intact.

## Testing Strategy

### What to Test

**Domain Layer (Critical)**
- Test business logic exhaustively
- Verify entity state transitions
- Validate business rule enforcement
- Test edge cases and error conditions

**Application Layer (Important)**
- Test use case orchestration
- Verify correct repository interactions (use mocks)
- Test error handling and recovery
- Validate data transformations

**Infrastructure Layer (Selective)**
- Test repository implementations against real storage
- Verify HTTP parsing and response building
- Test configuration loading
- Integration tests for external dependencies

### How to Test

```php
// Domain tests - pure unit tests, no dependencies
$order = new Order('ORD-001', 'customer@example.com', 99.99);
assert($order->getTotal() === 99.99);

// Application tests - mock dependencies
$mockRepo = new MockOrderRepository();
$service = new OrderService($mockRepo);
$result = $service->createOrder('customer@example.com', 99.99);

// Infrastructure tests - integration tests
$repo = new InMemoryOrderRepository();
$repo->save($order);
$retrieved = $repo->findById($order->getId());
```

### Test Organization

- Unit tests run in milliseconds without external dependencies
- Integration tests verify interactions with databases, APIs
- Separate test suites for speed and feedback cycles
- CI/CD runs fast tests on every commit, slow tests on deployment

## What This Is Not

### Not a Framework
This is not Laravel, Symfony, Slim, or any framework. It's an architectural pattern that can be applied within or without frameworks. Frameworks make decisions for you; this shows you how to make those decisions yourself.

### Not a Tutorial
This is not a step-by-step learning resource. It assumes you understand PHP, OOP, and basic software engineering principles. It demonstrates *how* systems are structured, not *why* you should structure them (that's a separate discussion).

### Not a Laravel Clone
While Laravel is an excellent framework, blindly copying its patterns without understanding underlying principles leads to brittle systems. This repository shows the foundations that frameworks abstract away.

### Not Production-Ready Out of the Box
This skeleton lacks:
- Database migrations and schema management
- Authentication and authorization
- Rate limiting and security hardening
- Production-grade logging and monitoring
- Caching strategies
- Background job processing
- API versioning

These are intentionally omitted to keep focus on architecture. Real systems need these components integrated thoughtfully.

## Requirements

- **PHP 8.1 or higher**
  - Uses typed properties, constructor property promotion, union types
  - Requires OPcache for production performance
  
- **Composer 2.0 or higher**
  - Dependency management and PSR-4 autoloading

- **Extensions**
  - `mbstring` (string handling)
  - `json` (API responses)

## Getting Started

### Installation

```bash
# Clone repository
git clone https://github.com/satyanagara/php-system-architecture.git
cd php-system-architecture

# Install dependencies
composer install

# Copy environment configuration
cp config/env.example.php config/env.php

# Configure environment settings
nano config/env.php
```

### Running Locally

```bash
# Using PHP built-in server (development only)
php -S localhost:8000 -t public

# Access application
curl http://localhost:8000
curl http://localhost:8000/orders
curl -X POST http://localhost:8000/orders/create \
  -H "Content-Type: application/json" \
  -d '{"email":"customer@example.com","amount":149.99}'
```

### Running Tests

```bash
# Run test suite
php tests/OrderTest.php

# Or with PHPUnit (if installed)
./vendor/bin/phpunit tests/
```

### Project Setup for Real Development

1. Configure web server (Nginx/Apache) to point to `public/` directory
2. Set up environment variables for production
3. Implement database persistence (replace `InMemoryOrderRepository`)
4. Add authentication/authorization layer
5. Integrate monitoring and logging
6. Set up CI/CD pipeline
7. Configure error tracking (Sentry, Rollbar)

## Extending This Architecture

### Adding a New Domain Entity

1. Create entity in `src/Domain/YourEntity/`
2. Define repository interface
3. Implement application service in `src/Application/YourEntity/`
4. Create infrastructure implementation (persistence)
5. Wire dependencies in `Kernel`
6. Add routes in `Kernel` for HTTP access

### Integrating a Database

1. Create implementation: `Infrastructure/Persistence/MysqlOrderRepository.php`
2. Implement `OrderRepository` interface
3. Inject database connection in Kernel
4. Update configuration with database credentials
5. Add migration strategy

### Adding Middleware

Create middleware abstraction in `Infrastructure/Http/Middleware/` and chain in Kernel:

```php
$response = $middleware->handle($request, function($req) use ($service) {
    return $service->handle($req);
});
```

## Key Takeaways

1. **Architecture is about boundaries** - Clear interfaces between layers prevent coupling
2. **Explicit is better than implicit** - Manual DI shows the true cost of dependencies
3. **Business logic is sacred** - Domain layer must remain pure and framework-agnostic
4. **Production systems are about trade-offs** - Every decision has costs and benefits
5. **Simplicity scales** - Complex abstractions make debugging harder at 3 AM

## License

MIT License - Use this however you want. No attribution required.

## Contributing

This is a reference implementation, not a collaborative framework. Fork it, modify it, learn from it, but understand the principles before changing the structure.

---

**Remember:** The best architecture is the one your team can understand, maintain, and evolve over years. Start simple, add complexity only when needed, and always document your reasoning.
