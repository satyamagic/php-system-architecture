<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\Order\OrderService;
use App\Infrastructure\Logging\Logger;
use Exception;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Kernel - Application kernel responsible for request handling
 * 
 * The Kernel is the heart of the HTTP layer. It:
 * - Routes incoming requests to handlers
 * - Manages dependency injection (manually wiring dependencies)
 * - Handles errors and exceptions
 * - Coordinates request/response lifecycle
 * 
 * This is where the application is "bootstrapped" - all dependencies
 * are constructed and wired together. In larger systems, consider:
 * - Extracting routing to a dedicated Router class
 * - Using a service container (but keep it explicit)
 * - Implementing middleware pipeline
 * - Adding request validation layer
 */
final class Kernel
{
    private OrderService $orderService;
    private Logger $logger;
    private bool $debug;
    
    /**
     * @param OrderService $orderService Order application service
     * @param Logger $logger Logger instance
     * @param bool $debug Enable debug mode (show detailed errors)
     */
    public function __construct(
        OrderService $orderService,
        Logger $logger,
        bool $debug = false
    ) {
        $this->orderService = $orderService;
        $this->logger = $logger;
        $this->debug = $debug;
    }
    
    /**
     * Handle an HTTP request
     * 
     * This is the main entry point for request processing. It:
     * 1. Matches the route
     * 2. Executes the appropriate handler
     * 3. Catches and handles exceptions
     * 4. Returns an HTTP response
     * 
     * @param Request $request The HTTP request
     * @return Response The HTTP response
     */
    public function handle(Request $request): Response
    {
        try {
            $this->logger->info('Request received', [
                'method' => $request->getMethod(),
                'path' => $request->getPath(),
            ]);
            
            // Route the request to appropriate handler
            $response = $this->route($request);
            
            $this->logger->info('Request handled successfully', [
                'status' => $response->getStatusCode(),
            ]);
            
            return $response;
            
        } catch (InvalidArgumentException $e) {
            // Client errors (validation, bad input)
            $this->logger->warning('Client error', [
                'error' => $e->getMessage(),
                'path' => $request->getPath(),
            ]);
            
            return Response::badRequest($e->getMessage());
            
        } catch (RuntimeException $e) {
            // Application errors (not found, business logic failures)
            $this->logger->warning('Application error', [
                'error' => $e->getMessage(),
                'path' => $request->getPath(),
            ]);
            
            // Check for "not found" patterns
            if (str_contains($e->getMessage(), 'not found')) {
                return Response::notFound($e->getMessage());
            }
            
            return Response::error($e->getMessage(), 400);
            
        } catch (Throwable $e) {
            // Unexpected errors - log full details
            $this->logger->error('Unexpected error', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // In debug mode, show full error. In production, hide details
            $message = $this->debug
                ? $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine()
                : 'An internal error occurred';
            
            return Response::error($message, 500);
        }
    }
    
    /**
     * Route request to appropriate handler
     * 
     * Simple path-based routing. For production systems, consider:
     * - Route parameters (/orders/{id})
     * - Route grouping and prefixes
     * - Method-based routing (GET /orders vs POST /orders)
     * - Middleware per route
     * - Using a routing library (FastRoute, Symfony Routing)
     * 
     * @param Request $request The HTTP request
     * @return Response The HTTP response
     */
    private function route(Request $request): Response
    {
        $method = $request->getMethod();
        $path = $request->getPath();
        
        // Home route
        if ($method === 'GET' && $path === '/') {
            return $this->homeHandler();
        }
        
        // List all orders
        if ($method === 'GET' && $path === '/orders') {
            return $this->listOrdersHandler();
        }
        
        // Get specific order
        if ($method === 'GET' && preg_match('#^/orders/([^/]+)$#', $path, $matches)) {
            return $this->getOrderHandler($matches[1]);
        }
        
        // Create new order
        if ($method === 'POST' && $path === '/orders/create') {
            return $this->createOrderHandler($request);
        }
        
        // Confirm order
        if ($method === 'POST' && preg_match('#^/orders/([^/]+)/confirm$#', $path, $matches)) {
            return $this->confirmOrderHandler($matches[1]);
        }
        
        // Cancel order
        if ($method === 'POST' && preg_match('#^/orders/([^/]+)/cancel$#', $path, $matches)) {
            return $this->cancelOrderHandler($matches[1]);
        }
        
        // Delete order
        if ($method === 'DELETE' && preg_match('#^/orders/([^/]+)$#', $path, $matches)) {
            return $this->deleteOrderHandler($matches[1]);
        }
        
        // Get revenue statistics
        if ($method === 'GET' && $path === '/stats/revenue') {
            return $this->revenueStatsHandler();
        }
        
        // No route matched - 404
        $this->logger->warning('Route not found', [
            'method' => $method,
            'path' => $path,
        ]);
        
        return Response::notFound("Route not found: {$method} {$path}");
    }
    
    /**
     * Home page handler
     */
    private function homeHandler(): Response
    {
        $html = '<!DOCTYPE html>
<html>
<head>
    <title>PHP System Architecture</title>
    <style>
        body { font-family: sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        h1 { color: #333; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>PHP System Architecture</h1>
    <p>A production-minded PHP application demonstrating clean architecture principles.</p>
    
    <h2>Available Endpoints</h2>
    <ul>
        <li><code>GET /orders</code> - List all orders</li>
        <li><code>GET /orders/{id}</code> - Get specific order</li>
        <li><code>POST /orders/create</code> - Create new order</li>
        <li><code>POST /orders/{id}/confirm</code> - Confirm an order</li>
        <li><code>POST /orders/{id}/cancel</code> - Cancel an order</li>
        <li><code>DELETE /orders/{id}</code> - Delete an order</li>
        <li><code>GET /stats/revenue</code> - Get revenue statistics</li>
    </ul>
    
    <h2>Example Usage</h2>
    <pre>
# Create an order
curl -X POST http://localhost:8000/orders/create \
  -H "Content-Type: application/json" \
  -d \'{"email":"customer@example.com","amount":149.99}\'

# List all orders
curl http://localhost:8000/orders

# Get revenue stats
curl http://localhost:8000/stats/revenue
    </pre>
    
    <p><strong>Author:</strong> Satya Nagara</p>
</body>
</html>';
        
        return Response::html($html);
    }
    
    /**
     * List all orders
     */
    private function listOrdersHandler(): Response
    {
        $orders = $this->orderService->getAllOrders();
        
        $data = array_map(fn($order) => $order->toArray(), $orders);
        
        return Response::json([
            'orders' => $data,
            'count' => count($data),
        ]);
    }
    
    /**
     * Get a specific order
     */
    private function getOrderHandler(string $orderId): Response
    {
        $order = $this->orderService->getOrder($orderId);
        
        return Response::json($order->toArray());
    }
    
    /**
     * Create a new order
     */
    private function createOrderHandler(Request $request): Response
    {
        // Parse JSON body
        $body = $request->getJsonBody();
        
        if ($body === null) {
            throw new InvalidArgumentException('Invalid JSON body');
        }
        
        // Validate required fields
        if (!isset($body['email']) || !isset($body['amount'])) {
            throw new InvalidArgumentException('Missing required fields: email, amount');
        }
        
        // Create order through service
        $order = $this->orderService->createOrder(
            (string) $body['email'],
            (float) $body['amount']
        );
        
        return Response::created($order->toArray());
    }
    
    /**
     * Confirm an order
     */
    private function confirmOrderHandler(string $orderId): Response
    {
        $order = $this->orderService->confirmOrder($orderId);
        
        return Response::json($order->toArray());
    }
    
    /**
     * Cancel an order
     */
    private function cancelOrderHandler(string $orderId): Response
    {
        $order = $this->orderService->cancelOrder($orderId);
        
        return Response::json($order->toArray());
    }
    
    /**
     * Delete an order
     */
    private function deleteOrderHandler(string $orderId): Response
    {
        $this->orderService->deleteOrder($orderId);
        
        return Response::json([
            'message' => 'Order deleted successfully',
            'order_id' => $orderId,
        ]);
    }
    
    /**
     * Get revenue statistics
     */
    private function revenueStatsHandler(): Response
    {
        $totalRevenue = $this->orderService->calculateTotalRevenue();
        $orderCount = count($this->orderService->getAllOrders());
        
        return Response::json([
            'total_revenue' => $totalRevenue,
            'order_count' => $orderCount,
            'average_order_value' => $orderCount > 0 ? $totalRevenue / $orderCount : 0,
        ]);
    }
}
