<?php

declare(strict_types=1);

namespace App\Application\Order;

use App\Domain\Order\Order;
use App\Domain\Order\OrderRepository;
use InvalidArgumentException;
use RuntimeException;

/**
 * OrderService - Application service for order operations
 * 
 * This service orchestrates use cases involving orders. It coordinates
 * between the domain layer and infrastructure, but doesn't contain
 * business logic itself - that belongs in domain entities.
 * 
 * Responsibilities:
 * - Coordinate domain operations
 * - Manage transaction boundaries (in real systems)
 * - Transform data between layers
 * - Handle application-level concerns
 * 
 * This is NOT a "god object" - complex operations should be broken
 * into multiple focused services or command handlers.
 */
final class OrderService
{
    private OrderRepository $orderRepository;
    
    /**
     * @param OrderRepository $orderRepository Repository for order persistence
     */
    public function __construct(OrderRepository $orderRepository)
    {
        $this->orderRepository = $orderRepository;
    }
    
    /**
     * Create a new order
     * 
     * This use case demonstrates:
     * - ID generation (in real systems, use UUID or database sequence)
     * - Domain entity creation
     * - Validation through domain rules
     * - Persistence coordination
     * 
     * @param string $customerEmail Customer's email address
     * @param float $amount Order amount
     * @return Order The created order
     * 
     * @throws InvalidArgumentException If validation fails
     */
    public function createOrder(string $customerEmail, float $amount): Order
    {
        // Generate unique order ID
        // In production: use UUID, database sequence, or distributed ID generator
        $orderId = $this->generateOrderId();
        
        // Domain entity enforces business rules during construction
        $order = new Order($orderId, $customerEmail, $amount);
        
        // Persist the order
        $this->orderRepository->save($order);
        
        return $order;
    }
    
    /**
     * Retrieve an order by ID
     * 
     * @param string $orderId The order ID
     * @return Order The order
     * 
     * @throws RuntimeException If order not found
     */
    public function getOrder(string $orderId): Order
    {
        $order = $this->orderRepository->findById($orderId);
        
        if ($order === null) {
            throw new RuntimeException("Order not found: {$orderId}");
        }
        
        return $order;
    }
    
    /**
     * Retrieve all orders for a customer
     * 
     * @param string $customerEmail Customer's email
     * @return Order[] Array of orders
     */
    public function getCustomerOrders(string $customerEmail): array
    {
        return $this->orderRepository->findByCustomerEmail($customerEmail);
    }
    
    /**
     * Retrieve all orders
     * 
     * Note: In production systems, this should be paginated
     * to avoid loading excessive data into memory
     * 
     * @return Order[] Array of all orders
     */
    public function getAllOrders(): array
    {
        return $this->orderRepository->findAll();
    }
    
    /**
     * Confirm an order
     * 
     * This use case demonstrates:
     * - Loading domain entity
     * - Executing domain behavior
     * - Persisting state changes
     * 
     * @param string $orderId The order ID
     * @return Order The confirmed order
     * 
     * @throws RuntimeException If order not found
     * @throws InvalidArgumentException If order cannot be confirmed
     */
    public function confirmOrder(string $orderId): Order
    {
        // Load the order
        $order = $this->getOrder($orderId);
        
        // Execute domain logic (business rules enforced here)
        $order->confirm();
        
        // Persist the updated state
        $this->orderRepository->save($order);
        
        return $order;
    }
    
    /**
     * Cancel an order
     * 
     * @param string $orderId The order ID
     * @return Order The cancelled order
     * 
     * @throws RuntimeException If order not found
     * @throws InvalidArgumentException If order cannot be cancelled
     */
    public function cancelOrder(string $orderId): Order
    {
        $order = $this->getOrder($orderId);
        
        // Domain entity enforces cancellation rules
        $order->cancel();
        
        $this->orderRepository->save($order);
        
        return $order;
    }
    
    /**
     * Delete an order
     * 
     * Note: In real systems, consider soft deletes or archiving
     * instead of hard deletes for audit trails
     * 
     * @param string $orderId The order ID
     * @return bool True if deleted
     * 
     * @throws RuntimeException If order not found
     */
    public function deleteOrder(string $orderId): bool
    {
        // Verify order exists before attempting delete
        $this->getOrder($orderId);
        
        return $this->orderRepository->delete($orderId);
    }
    
    /**
     * Calculate total revenue from all orders
     * 
     * This is an example of an application-level query that
     * doesn't modify state. In larger systems, consider using
     * dedicated query handlers (CQRS pattern)
     * 
     * @return float Total revenue
     */
    public function calculateTotalRevenue(): float
    {
        $orders = $this->orderRepository->findAll();
        
        return array_reduce(
            $orders,
            fn(float $total, Order $order) => $total + $order->getAmount(),
            0.0
        );
    }
    
    /**
     * Generate a unique order ID
     * 
     * In production systems, use:
     * - UUID (ramsey/uuid)
     * - Database auto-increment
     * - Distributed ID generator (Snowflake, ULID)
     * - External service
     * 
     * This simple implementation is for demonstration only
     */
    private function generateOrderId(): string
    {
        return 'ORD-' . strtoupper(substr(uniqid(), -8));
    }
}
