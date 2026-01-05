<?php

declare(strict_types=1);

/**
 * Application Configuration
 * 
 * This file contains non-sensitive application settings that are
 * version-controlled and shared across all environments.
 * 
 * For environment-specific or sensitive configuration (database
 * credentials, API keys), use env.php instead.
 */

return [
    /**
     * Application name and metadata
     */
    'app' => [
        'name' => 'PHP System Architecture',
        'version' => '1.0.0',
        'author' => 'Satya Nagara',
    ],
    
    /**
     * Logging configuration
     */
    'logging' => [
        'enabled' => true,
        'file' => __DIR__ . '/../storage/logs/app.log',
        'level' => 'DEBUG', // DEBUG, INFO, WARNING, ERROR
    ],
    
    /**
     * Error handling
     */
    'errors' => [
        'display' => false, // Show detailed errors (set via environment)
        'log' => true,      // Log errors
    ],
    
    /**
     * HTTP configuration
     */
    'http' => [
        'default_content_type' => 'application/json',
        'cors_enabled' => false,
        'cors_origins' => ['*'],
    ],
    
    /**
     * Timezone
     */
    'timezone' => 'UTC',
];
