<?php

declare(strict_types=1);

namespace App\Domain\Order;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Order Entity - Core domain object representing a customer order
 * 
 * This is a pure domain entity with no dependencies on infrastructure.
 * It encapsulates business rules and maintains its own invariants.
 * 
 * Business Rules:
 * - Order ID must be unique and non-empty
 * - Email must be valid
 * - Amount must be positive
 * - Status transitions follow defined rules
 */
final class Order
{
    private const STATUS_PENDING = 'pending';
    private const STATUS_CONFIRMED = 'confirmed';
    private const STATUS_CANCELLED = 'cancelled';
    
    private const VALID_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLED,
    ];
    
    private string $id;
    private string $customerEmail;
    private float $amount;
    private string $status;
    private DateTimeImmutable $createdAt;
    private ?DateTimeImmutable $updatedAt;
    
    /**
     * Create a new Order instance
     * 
     * @param string $id Unique order identifier
     * @param string $customerEmail Customer's email address
     * @param float $amount Order total amount
     * @param string $status Current order status (defaults to pending)
     * @param DateTimeImmutable|null $createdAt Creation timestamp
     * @param DateTimeImmutable|null $updatedAt Last update timestamp
     * 
     * @throws InvalidArgumentException If any business rule is violated
     */
    public function __construct(
        string $id,
        string $customerEmail,
        float $amount,
        string $status = self::STATUS_PENDING,
        ?DateTimeImmutable $createdAt = null,
        ?DateTimeImmutable $updatedAt = null
    ) {
        $this->validateId($id);
        $this->validateEmail($customerEmail);
        $this->validateAmount($amount);
        $this->validateStatus($status);
        
        $this->id = $id;
        $this->customerEmail = $customerEmail;
        $this->amount = $amount;
        $this->status = $status;
        $this->createdAt = $createdAt ?? new DateTimeImmutable();
        $this->updatedAt = $updatedAt;
    }
    
    /**
     * Confirm the order
     * 
     * Business rule: Only pending orders can be confirmed
     * 
     * @throws InvalidArgumentException If order cannot be confirmed
     */
    public function confirm(): void
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new InvalidArgumentException(
                "Cannot confirm order. Current status: {$this->status}"
            );
        }
        
        $this->status = self::STATUS_CONFIRMED;
        $this->updatedAt = new DateTimeImmutable();
    }
    
    /**
     * Cancel the order
     * 
     * Business rule: Cannot cancel already confirmed orders
     * 
     * @throws InvalidArgumentException If order cannot be cancelled
     */
    public function cancel(): void
    {
        if ($this->status === self::STATUS_CONFIRMED) {
            throw new InvalidArgumentException(
                "Cannot cancel confirmed order"
            );
        }
        
        $this->status = self::STATUS_CANCELLED;
        $this->updatedAt = new DateTimeImmutable();
    }
    
    /**
     * Check if order is pending
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
    
    /**
     * Check if order is confirmed
     */
    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }
    
    /**
     * Check if order is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }
    
    // Getters
    
    public function getId(): string
    {
        return $this->id;
    }
    
    public function getCustomerEmail(): string
    {
        return $this->customerEmail;
    }
    
    public function getAmount(): float
    {
        return $this->amount;
    }
    
    public function getStatus(): string
    {
        return $this->status;
    }
    
    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
    
    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }
    
    /**
     * Convert order to array representation
     * Useful for serialization and API responses
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'customer_email' => $this->customerEmail,
            'amount' => $this->amount,
            'status' => $this->status,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }
    
    // Private validation methods
    
    private function validateId(string $id): void
    {
        if (empty(trim($id))) {
            throw new InvalidArgumentException('Order ID cannot be empty');
        }
    }
    
    private function validateEmail(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Invalid email address: {$email}");
        }
    }
    
    private function validateAmount(float $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException(
                "Order amount must be positive. Given: {$amount}"
            );
        }
    }
    
    private function validateStatus(string $status): void
    {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException(
                "Invalid order status: {$status}"
            );
        }
    }
}
