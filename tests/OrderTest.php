<?php

declare(strict_types=1);

/**
 * OrderTest - Example test demonstrating testing strategy
 * 
 * This test demonstrates how to test different layers of the architecture:
 * - Domain entities (pure unit tests)
 * - Application services (with mocked dependencies)
 * - Infrastructure implementations
 * 
 * For production systems, use PHPUnit or another testing framework.
 * This is a simple standalone test for demonstration purposes.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Application\Order\OrderService;
use App\Domain\Order\Order;
use App\Infrastructure\Persistence\InMemoryOrderRepository;

/**
 * Simple test runner
 */
class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];
    
    public function test(string $description, callable $testCase): void
    {
        try {
            $testCase();
            $this->passed++;
            echo "✓ {$description}\n";
        } catch (Exception $e) {
            $this->failed++;
            $this->failures[] = [
                'description' => $description,
                'error' => $e->getMessage(),
            ];
            echo "✗ {$description}\n";
            echo "  Error: {$e->getMessage()}\n";
        }
    }
    
    public function assert(bool $condition, string $message = 'Assertion failed'): void
    {
        if (!$condition) {
            throw new Exception($message);
        }
    }
    
    public function assertEquals($expected, $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $msg = $message ?: "Expected " . var_export($expected, true) . " but got " . var_export($actual, true);
            throw new Exception($msg);
        }
    }
    
    public function summary(): void
    {
        echo "\n" . str_repeat('=', 50) . "\n";
        echo "Tests: {$this->passed} passed, {$this->failed} failed\n";
        
        if ($this->failed > 0) {
            echo "\nFailures:\n";
            foreach ($this->failures as $failure) {
                echo "- {$failure['description']}: {$failure['error']}\n";
            }
            exit(1);
        }
        
        echo "\nAll tests passed! ✓\n";
        exit(0);
    }
}

$test = new TestRunner();

echo "Running PHP System Architecture Tests\n";
echo str_repeat('=', 50) . "\n\n";

// ============================================================
// DOMAIN LAYER TESTS
// ============================================================

echo "Domain Layer Tests:\n";
echo str_repeat('-', 50) . "\n";

$test->test('Order can be created with valid data', function () use ($test) {
    $order = new Order('ORD-001', 'customer@example.com', 99.99);
    
    $test->assertEquals('ORD-001', $order->getId());
    $test->assertEquals('customer@example.com', $order->getCustomerEmail());
    $test->assertEquals(99.99, $order->getAmount());
    $test->assertEquals('pending', $order->getStatus());
});

$test->test('Order rejects invalid email', function () use ($test) {
    try {
        new Order('ORD-001', 'invalid-email', 99.99);
        throw new Exception('Should have thrown InvalidArgumentException');
    } catch (InvalidArgumentException $e) {
        $test->assert(str_contains($e->getMessage(), 'Invalid email'));
    }
});

$test->test('Order rejects negative amount', function () use ($test) {
    try {
        new Order('ORD-001', 'customer@example.com', -10.00);
        throw new Exception('Should have thrown InvalidArgumentException');
    } catch (InvalidArgumentException $e) {
        $test->assert(str_contains($e->getMessage(), 'must be positive'));
    }
});

$test->test('Order can be confirmed', function () use ($test) {
    $order = new Order('ORD-001', 'customer@example.com', 99.99);
    $order->confirm();
    
    $test->assert($order->isConfirmed());
    $test->assertEquals('confirmed', $order->getStatus());
});

$test->test('Confirmed order cannot be cancelled', function () use ($test) {
    $order = new Order('ORD-001', 'customer@example.com', 99.99);
    $order->confirm();
    
    try {
        $order->cancel();
        throw new Exception('Should have thrown InvalidArgumentException');
    } catch (InvalidArgumentException $e) {
        $test->assert(str_contains($e->getMessage(), 'Cannot cancel confirmed'));
    }
});

$test->test('Pending order can be cancelled', function () use ($test) {
    $order = new Order('ORD-001', 'customer@example.com', 99.99);
    $order->cancel();
    
    $test->assert($order->isCancelled());
    $test->assertEquals('cancelled', $order->getStatus());
});

$test->test('Order can be converted to array', function () use ($test) {
    $order = new Order('ORD-001', 'customer@example.com', 99.99);
    $array = $order->toArray();
    
    $test->assertEquals('ORD-001', $array['id']);
    $test->assertEquals('customer@example.com', $array['customer_email']);
    $test->assertEquals(99.99, $array['amount']);
    $test->assert(isset($array['created_at']));
});

// ============================================================
// INFRASTRUCTURE LAYER TESTS
// ============================================================

echo "\nInfrastructure Layer Tests:\n";
echo str_repeat('-', 50) . "\n";

$test->test('InMemoryRepository can save and retrieve orders', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $order = new Order('ORD-001', 'customer@example.com', 99.99);
    
    $repository->save($order);
    $retrieved = $repository->findById('ORD-001');
    
    $test->assert($retrieved !== null);
    $test->assertEquals('ORD-001', $retrieved->getId());
});

$test->test('InMemoryRepository returns null for non-existent order', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $result = $repository->findById('NON-EXISTENT');
    
    $test->assert($result === null);
});

$test->test('InMemoryRepository can find orders by customer email', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    
    $order1 = new Order('ORD-001', 'customer@example.com', 99.99);
    $order2 = new Order('ORD-002', 'customer@example.com', 149.99);
    $order3 = new Order('ORD-003', 'other@example.com', 49.99);
    
    $repository->save($order1);
    $repository->save($order2);
    $repository->save($order3);
    
    $orders = $repository->findByCustomerEmail('customer@example.com');
    
    $test->assertEquals(2, count($orders));
});

$test->test('InMemoryRepository can delete orders', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $order = new Order('ORD-001', 'customer@example.com', 99.99);
    
    $repository->save($order);
    $deleted = $repository->delete('ORD-001');
    
    $test->assert($deleted === true);
    $test->assert($repository->findById('ORD-001') === null);
});

$test->test('InMemoryRepository can retrieve all orders', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    
    $repository->save(new Order('ORD-001', 'customer1@example.com', 99.99));
    $repository->save(new Order('ORD-002', 'customer2@example.com', 149.99));
    $repository->save(new Order('ORD-003', 'customer3@example.com', 49.99));
    
    $allOrders = $repository->findAll();
    
    $test->assertEquals(3, count($allOrders));
});

// ============================================================
// APPLICATION LAYER TESTS
// ============================================================

echo "\nApplication Layer Tests:\n";
echo str_repeat('-', 50) . "\n";

$test->test('OrderService can create orders', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    $order = $service->createOrder('customer@example.com', 99.99);
    
    $test->assert($order->getId() !== '');
    $test->assertEquals('customer@example.com', $order->getCustomerEmail());
    $test->assertEquals(99.99, $order->getAmount());
});

$test->test('OrderService can retrieve orders', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    $created = $service->createOrder('customer@example.com', 99.99);
    $retrieved = $service->getOrder($created->getId());
    
    $test->assertEquals($created->getId(), $retrieved->getId());
});

$test->test('OrderService throws exception for non-existent order', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    try {
        $service->getOrder('NON-EXISTENT');
        throw new Exception('Should have thrown RuntimeException');
    } catch (RuntimeException $e) {
        $test->assert(str_contains($e->getMessage(), 'not found'));
    }
});

$test->test('OrderService can confirm orders', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    $order = $service->createOrder('customer@example.com', 99.99);
    $confirmed = $service->confirmOrder($order->getId());
    
    $test->assert($confirmed->isConfirmed());
});

$test->test('OrderService can cancel orders', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    $order = $service->createOrder('customer@example.com', 99.99);
    $cancelled = $service->cancelOrder($order->getId());
    
    $test->assert($cancelled->isCancelled());
});

$test->test('OrderService can calculate total revenue', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    $service->createOrder('customer1@example.com', 100.00);
    $service->createOrder('customer2@example.com', 200.00);
    $service->createOrder('customer3@example.com', 300.00);
    
    $revenue = $service->calculateTotalRevenue();
    
    $test->assertEquals(600.00, $revenue);
});

$test->test('OrderService can get customer orders', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    $service->createOrder('customer@example.com', 100.00);
    $service->createOrder('customer@example.com', 200.00);
    $service->createOrder('other@example.com', 300.00);
    
    $orders = $service->getCustomerOrders('customer@example.com');
    
    $test->assertEquals(2, count($orders));
});

$test->test('OrderService can delete orders', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    $order = $service->createOrder('customer@example.com', 99.99);
    $result = $service->deleteOrder($order->getId());
    
    $test->assert($result === true);
    
    try {
        $service->getOrder($order->getId());
        throw new Exception('Order should not exist');
    } catch (RuntimeException $e) {
        $test->assert(true);
    }
});

// ============================================================
// INTEGRATION TESTS
// ============================================================

echo "\nIntegration Tests:\n";
echo str_repeat('-', 50) . "\n";

$test->test('Full order lifecycle', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    // Create order
    $order = $service->createOrder('customer@example.com', 199.99);
    $test->assert($order->isPending());
    
    // Confirm order
    $confirmed = $service->confirmOrder($order->getId());
    $test->assert($confirmed->isConfirmed());
    
    // Verify persistence
    $retrieved = $service->getOrder($order->getId());
    $test->assert($retrieved->isConfirmed());
    
    // Calculate revenue
    $revenue = $service->calculateTotalRevenue();
    $test->assertEquals(199.99, $revenue);
});

$test->test('Business rules are enforced across layers', function () use ($test) {
    $repository = new InMemoryOrderRepository();
    $service = new OrderService($repository);
    
    // Create and confirm order
    $order = $service->createOrder('customer@example.com', 99.99);
    $service->confirmOrder($order->getId());
    
    // Try to cancel confirmed order (should fail)
    try {
        $service->cancelOrder($order->getId());
        throw new Exception('Should not be able to cancel confirmed order');
    } catch (InvalidArgumentException $e) {
        $test->assert(str_contains($e->getMessage(), 'Cannot cancel confirmed'));
    }
});

// Print test summary
$test->summary();
