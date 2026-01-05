# Quick Start Guide

## Prerequisites

- PHP 8.1 or higher
- Composer (optional - basic autoloader included)
- curl (for testing API)

## Installation

```bash
# Clone or download the repository
cd php-system-architecture

# If you have Composer installed
composer install

# If you don't have Composer, the included vendor/autoload.php will work
```

## Run Tests

```bash
php tests/OrderTest.php
```

Expected output:
```
Running PHP System Architecture Tests
==================================================

Domain Layer Tests:
--------------------------------------------------
✓ Order can be created with valid data
✓ Order rejects invalid email
...
==================================================
Tests: 22 passed, 0 failed

All tests passed! ✓
```

## Start the Application

```bash
# Start PHP development server
php -S localhost:8000 -t public
```

Open your browser to http://localhost:8000

## Test the API

### Create an Order

```bash
curl -X POST http://localhost:8000/orders/create \
  -H "Content-Type: application/json" \
  -d '{"email":"customer@example.com","amount":149.99}'
```

Response:
```json
{
  "id": "ORD-12345678",
  "customer_email": "customer@example.com",
  "amount": 149.99,
  "status": "pending",
  "created_at": "2026-01-05 10:30:00",
  "updated_at": null
}
```

### List All Orders

```bash
curl http://localhost:8000/orders
```

### Get Specific Order

```bash
curl http://localhost:8000/orders/ORD-12345678
```

### Confirm an Order

```bash
curl -X POST http://localhost:8000/orders/ORD-12345678/confirm
```

### Cancel an Order

```bash
curl -X POST http://localhost:8000/orders/ORD-12345678/cancel
```

### Delete an Order

```bash
curl -X DELETE http://localhost:8000/orders/ORD-12345678
```

### Get Revenue Statistics

```bash
curl http://localhost:8000/stats/revenue
```

Response:
```json
{
  "total_revenue": 299.98,
  "order_count": 2,
  "average_order_value": 149.99
}
```

## Run Complete Demo

```bash
chmod +x demo.sh
./demo.sh
```

This script demonstrates:
- Creating multiple orders
- Listing orders
- Confirming and cancelling orders
- Getting statistics
- Error handling

## Understanding the Code

### 1. Start with the Domain Layer

Read `src/Domain/Order/Order.php` - This is pure business logic:
- How orders are created
- What rules they enforce
- How state transitions work

### 2. Check the Repository Interface

Read `src/Domain/Order/OrderRepository.php` - This defines the contract:
- What operations are needed
- No implementation details
- Domain defines, infrastructure implements

### 3. Look at Application Service

Read `src/Application/Order/OrderService.php` - This orchestrates use cases:
- Coordinates domain operations
- Uses repository interface
- No business rules (delegates to domain)

### 4. Examine Infrastructure

Read `src/Infrastructure/Persistence/InMemoryOrderRepository.php`:
- Implements the repository interface
- Concrete implementation detail
- Easily replaceable

### 5. Understand HTTP Layer

Read `src/Infrastructure/Http/Kernel.php`:
- Routes requests
- Handles errors
- Coordinates services
- Returns responses

### 6. See How It's Bootstrapped

Read `public/index.php`:
- Manual dependency injection
- Explicit wiring
- Configuration loading
- Error handling setup

## Common Tasks

### Add a New Field to Order

1. Update `src/Domain/Order/Order.php`
2. Update validation rules
3. Update `toArray()` method
4. Tests still pass (or update them)

### Switch to Database Storage

1. Create `src/Infrastructure/Persistence/MysqlOrderRepository.php`
2. Implement `OrderRepository` interface
3. Update `public/index.php` to inject new repository
4. Domain and Application layers unchanged

### Add Authentication

1. Create `src/Infrastructure/Http/Middleware/AuthMiddleware.php`
2. Integrate in Kernel before routing
3. Protect specific routes
4. Domain layer unaffected

### Add Validation

1. Create `src/Infrastructure/Http/Middleware/ValidationMiddleware.php`
2. Define validation rules
3. Apply before handlers
4. Keep domain validation separate

## File Organization

```
Business Logic → Domain Layer (what we're building)
Use Cases → Application Layer (how we use it)
Technical Details → Infrastructure Layer (how it works)
Entry Point → Public Layer (how it starts)
```

## Key Principles

1. **Domain is King**: Business logic is most important and protected
2. **Dependencies Point Inward**: Domain → Application → Infrastructure
3. **Interfaces Over Implementation**: Program to contracts
4. **Explicit Over Implicit**: Show all dependencies clearly
5. **Test at Every Layer**: Unit → Integration → System

## What's Next?

- Read the comprehensive [README.md](README.md)
- Study the [ARCHITECTURE.md](ARCHITECTURE.md) for deep dive
- Run `php tests/OrderTest.php` to see tests
- Modify code and see what breaks
- Add your own entities and use cases

## Troubleshooting

### Port 8000 already in use

```bash
# Use different port
php -S localhost:8080 -t public

# Update URLs in tests
curl http://localhost:8080/orders
```

### Permission denied on demo.sh

```bash
chmod +x demo.sh
./demo.sh
```

### Tests failing

```bash
# Ensure PHP 8.1+
php --version

# Check for syntax errors
php -l src/Domain/Order/Order.php

# Run tests with error reporting
php -d display_errors=1 tests/OrderTest.php
```

### Orders not persisting

This is expected! The `InMemoryOrderRepository` loses data between requests. This is intentional for the demo. To persist:

1. Implement database repository
2. Or use session storage
3. Or write to files

---

**Need Help?** Read the inline code comments - every class and method is documented.

**Want to Learn More?** Study the tests in `tests/OrderTest.php` - they show how everything works.
