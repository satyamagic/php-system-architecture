<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use DateTimeImmutable;

/**
 * Logger - Simple logging abstraction
 * 
 * Provides basic logging capabilities with multiple severity levels.
 * This implementation writes to files, but can be easily replaced
 * with PSR-3 compatible loggers (Monolog, etc.)
 * 
 * For production systems, consider:
 * - Log rotation (logrotate, or library feature)
 * - Centralized logging (ELK stack, Datadog, Papertrail)
 * - Structured logging (JSON format)
 * - Context enrichment (request ID, user ID, etc.)
 * - Performance monitoring integration
 * - Log sampling for high-volume systems
 */
final class Logger
{
    private const LEVEL_DEBUG = 'DEBUG';
    private const LEVEL_INFO = 'INFO';
    private const LEVEL_WARNING = 'WARNING';
    private const LEVEL_ERROR = 'ERROR';
    
    private string $logFile;
    private string $minimumLevel;
    
    /**
     * Log level priority mapping (higher = more severe)
     */
    private const LEVEL_PRIORITY = [
        self::LEVEL_DEBUG => 0,
        self::LEVEL_INFO => 1,
        self::LEVEL_WARNING => 2,
        self::LEVEL_ERROR => 3,
    ];
    
    /**
     * @param string $logFile Path to log file
     * @param string $minimumLevel Minimum level to log (default: DEBUG)
     */
    public function __construct(string $logFile, string $minimumLevel = self::LEVEL_DEBUG)
    {
        $this->logFile = $logFile;
        $this->minimumLevel = $minimumLevel;
        
        // Ensure log directory exists
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * Log a debug message
     * 
     * Use for detailed debugging information, typically only enabled
     * in development environments
     * 
     * @param string $message Log message
     * @param array $context Additional context data
     */
    public function debug(string $message, array $context = []): void
    {
        $this->log(self::LEVEL_DEBUG, $message, $context);
    }
    
    /**
     * Log an informational message
     * 
     * Use for general informational messages about application flow
     * 
     * @param string $message Log message
     * @param array $context Additional context data
     */
    public function info(string $message, array $context = []): void
    {
        $this->log(self::LEVEL_INFO, $message, $context);
    }
    
    /**
     * Log a warning message
     * 
     * Use for exceptional occurrences that are not errors but may
     * require attention
     * 
     * @param string $message Log message
     * @param array $context Additional context data
     */
    public function warning(string $message, array $context = []): void
    {
        $this->log(self::LEVEL_WARNING, $message, $context);
    }
    
    /**
     * Log an error message
     * 
     * Use for error conditions that should be investigated
     * 
     * @param string $message Log message
     * @param array $context Additional context data (include exception if available)
     */
    public function error(string $message, array $context = []): void
    {
        $this->log(self::LEVEL_ERROR, $message, $context);
    }
    
    /**
     * Core logging method
     * 
     * @param string $level Log level
     * @param string $message Log message
     * @param array $context Additional context data
     */
    private function log(string $level, string $message, array $context): void
    {
        // Check if this level should be logged
        if (!$this->shouldLog($level)) {
            return;
        }
        
        // Format log entry
        $timestamp = (new DateTimeImmutable())->format('Y-m-d H:i:s.u');
        $contextJson = !empty($context) ? ' ' . json_encode($context) : '';
        $logEntry = "[{$timestamp}] {$level}: {$message}{$contextJson}\n";
        
        // Write to file
        // In production, use proper file locking and error handling
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Determine if a message at the given level should be logged
     * 
     * @param string $level The log level to check
     * @return bool True if should be logged
     */
    private function shouldLog(string $level): bool
    {
        $levelPriority = self::LEVEL_PRIORITY[$level] ?? 0;
        $minimumPriority = self::LEVEL_PRIORITY[$this->minimumLevel] ?? 0;
        
        return $levelPriority >= $minimumPriority;
    }
}
