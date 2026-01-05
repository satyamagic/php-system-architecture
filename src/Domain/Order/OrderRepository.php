<?php

declare(strict_types=1);

namespace App\Domain\Order;

/**
 * OrderRepository Interface - Contract for order persistence
 * 
 * This interface defines the contract for order persistence without
 * specifying implementation details. The domain layer defines what
 * operations are needed; infrastructure layer implements how.
 * 
 * This is a key principle of clean architecture: the domain defines
 * interfaces, infrastructure implements them. Dependencies point inward.
 */
interface OrderRepository
{
    /**
     * Persist an order
     * 
     * @param Order $order The order to save
     * @return void
     */
    public function save(Order $order): void;
    
    /**
     * Find an order by its unique identifier
     * 
     * @param string $id The order ID
     * @return Order|null The order if found, null otherwise
     */
    public function findById(string $id): ?Order;
    
    /**
     * Find all orders for a specific customer
     * 
     * @param string $customerEmail Customer's email address
     * @return Order[] Array of orders
     */
    public function findByCustomerEmail(string $customerEmail): array;
    
    /**
     * Retrieve all orders
     * 
     * @return Order[] Array of all orders
     */
    public function findAll(): array;
    
    /**
     * Delete an order
     * 
     * @param string $id The order ID to delete
     * @return bool True if deleted, false if not found
     */
    public function delete(string $id): bool;
}
