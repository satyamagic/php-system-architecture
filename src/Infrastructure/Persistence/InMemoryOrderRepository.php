<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Order\Order;
use App\Domain\Order\OrderRepository;

/**
 * InMemoryOrderRepository - In-memory implementation of OrderRepository
 * 
 * This implementation stores orders in memory (PHP array) making it:
 * - Perfect for development and testing
 * - Completely isolated (no database required)
 * - Fast and predictable
 * - Lost on script termination (not persistent)
 * 
 * For production systems, implement:
 * - MysqlOrderRepository (using PDO or Doctrine)
 * - PostgresOrderRepository
 * - MongoDbOrderRepository
 * - RedisOrderRepository (for caching)
 * 
 * The interface remains the same; only the implementation changes.
 * This is the power of dependency inversion.
 */
final class InMemoryOrderRepository implements OrderRepository
{
    /**
     * @var array<string, Order> In-memory storage indexed by order ID
     */
    private array $orders = [];
    
    /**
     * Persist an order in memory
     * 
     * Note: This implements "upsert" semantics - if an order with the
     * same ID exists, it will be replaced. This is useful for updates.
     * 
     * @param Order $order The order to save
     */
    public function save(Order $order): void
    {
        $this->orders[$order->getId()] = $order;
    }
    
    /**
     * Find an order by its unique identifier
     * 
     * @param string $id The order ID
     * @return Order|null The order if found, null otherwise
     */
    public function findById(string $id): ?Order
    {
        return $this->orders[$id] ?? null;
    }
    
    /**
     * Find all orders for a specific customer
     * 
     * Time complexity: O(n) where n is total number of orders
     * For production with large datasets, use database indexes
     * 
     * @param string $customerEmail Customer's email address
     * @return Order[] Array of orders
     */
    public function findByCustomerEmail(string $customerEmail): array
    {
        return array_values(
            array_filter(
                $this->orders,
                fn(Order $order) => $order->getCustomerEmail() === $customerEmail
            )
        );
    }
    
    /**
     * Retrieve all orders
     * 
     * Returns a copy of the array to prevent external modification
     * of internal state
     * 
     * @return Order[] Array of all orders
     */
    public function findAll(): array
    {
        return array_values($this->orders);
    }
    
    /**
     * Delete an order from memory
     * 
     * @param string $id The order ID to delete
     * @return bool True if deleted, false if not found
     */
    public function delete(string $id): bool
    {
        if (!isset($this->orders[$id])) {
            return false;
        }
        
        unset($this->orders[$id]);
        return true;
    }
    
    /**
     * Count total orders (utility method)
     * 
     * Useful for testing and debugging
     * 
     * @return int Number of orders in memory
     */
    public function count(): int
    {
        return count($this->orders);
    }
    
    /**
     * Clear all orders from memory (utility method)
     * 
     * Useful for testing to reset state between tests
     */
    public function clear(): void
    {
        $this->orders = [];
    }
}
