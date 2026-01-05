<?php

declare(strict_types=1);

/**
 * Front Controller - Application Entry Point
 * 
 * This is the single entry point for all HTTP requests. The web server
 * (Apache/Nginx) should be configured to route all requests to this file.
 * 
 * Responsibilities:
 * 1. Load Composer autoloader
 * 2. Load configuration
 * 3. Set up error handling
 * 4. Bootstrap the application (wire dependencies)
 * 5. Handle the request
 * 6. Send the response
 * 
 * This file should be kept minimal - complex logic belongs in classes.
 */

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

use App\Application\Order\OrderService;
use App\Infrastructure\Http\Kernel;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Logging\Logger;
use App\Infrastructure\Persistence\InMemoryOrderRepository;

// Load configuration
$appConfig = require __DIR__ . '/../config/app.php';
$envConfig = require __DIR__ . '/../config/env.php';

// Set timezone
date_default_timezone_set($appConfig['timezone']);

// Set up error handling
// Convert all errors to exceptions for consistent handling
set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) {
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

// Handle uncaught exceptions
set_exception_handler(function (Throwable $e) use ($envConfig) {
    // Log the error (in real systems, use proper logger)
    error_log(sprintf(
        "Uncaught exception: %s in %s:%d\nStack trace:\n%s",
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    ));
    
    // Send error response
    http_response_code(500);
    header('Content-Type: application/json');
    
    if ($envConfig['debug']) {
        echo json_encode([
            'error' => true,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => explode("\n", $e->getTraceAsString()),
        ], JSON_PRETTY_PRINT);
    } else {
        echo json_encode([
            'error' => true,
            'message' => 'An internal server error occurred',
        ]);
    }
    
    exit(1);
});

// Register shutdown function to catch fatal errors
register_shutdown_function(function () use ($envConfig) {
    $error = error_get_last();
    
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log(sprintf(
            "Fatal error: %s in %s:%d",
            $error['message'],
            $error['file'],
            $error['line']
        ));
        
        http_response_code(500);
        header('Content-Type: application/json');
        
        if ($envConfig['debug']) {
            echo json_encode([
                'error' => true,
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line'],
            ], JSON_PRETTY_PRINT);
        } else {
            echo json_encode([
                'error' => true,
                'message' => 'A fatal error occurred',
            ]);
        }
    }
});

// Bootstrap application - Manual dependency injection
// This is where we wire all dependencies together explicitly

// 1. Create logger instance
$logger = new Logger(
    $appConfig['logging']['file'],
    $appConfig['logging']['level']
);

// 2. Create repository (infrastructure layer)
$orderRepository = new InMemoryOrderRepository();

// 3. Create application service (application layer)
$orderService = new OrderService($orderRepository);

// 4. Create HTTP kernel (infrastructure layer)
$kernel = new Kernel(
    $orderService,
    $logger,
    $envConfig['debug']
);

// Create request from PHP globals
$request = Request::fromGlobals();

// Handle the request through the kernel
$response = $kernel->handle($request);

// Send the response to the client
$response->send();

// Application ends here
// In production, consider:
// - Request/response logging
// - Performance monitoring
// - Graceful shutdown handling
// - Connection pool cleanup
