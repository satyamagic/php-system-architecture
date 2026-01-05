<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

/**
 * Response - HTTP response builder
 * 
 * Provides a fluent interface for building HTTP responses with proper
 * status codes, headers, and body content. Separates response construction
 * from output, enabling testing and middleware manipulation.
 * 
 * This is a simple implementation. Production systems typically need:
 * - Content negotiation
 * - Streaming responses for large files
 * - Cookie management
 * - Redirect utilities
 * - PSR-7 compliance
 */
final class Response
{
    private int $statusCode;
    private array $headers;
    private string $body;
    
    /**
     * HTTP status codes (commonly used)
     */
    private const STATUS_TEXTS = [
        200 => 'OK',
        201 => 'Created',
        204 => 'No Content',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        422 => 'Unprocessable Entity',
        500 => 'Internal Server Error',
        503 => 'Service Unavailable',
    ];
    
    /**
     * @param int $statusCode HTTP status code
     * @param array $headers Response headers
     * @param string $body Response body
     */
    public function __construct(
        int $statusCode = 200,
        array $headers = [],
        string $body = ''
    ) {
        $this->statusCode = $statusCode;
        $this->headers = $headers;
        $this->body = $body;
    }
    
    /**
     * Create a successful JSON response
     * 
     * @param mixed $data Data to encode as JSON
     * @param int $statusCode HTTP status code (default 200)
     * @return self
     */
    public static function json($data, int $statusCode = 200): self
    {
        $body = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        
        return new self(
            $statusCode,
            ['Content-Type' => 'application/json'],
            $body
        );
    }
    
    /**
     * Create a plain text response
     * 
     * @param string $text Text content
     * @param int $statusCode HTTP status code (default 200)
     * @return self
     */
    public static function text(string $text, int $statusCode = 200): self
    {
        return new self(
            $statusCode,
            ['Content-Type' => 'text/plain; charset=utf-8'],
            $text
        );
    }
    
    /**
     * Create an HTML response
     * 
     * @param string $html HTML content
     * @param int $statusCode HTTP status code (default 200)
     * @return self
     */
    public static function html(string $html, int $statusCode = 200): self
    {
        return new self(
            $statusCode,
            ['Content-Type' => 'text/html; charset=utf-8'],
            $html
        );
    }
    
    /**
     * Create an error response
     * 
     * @param string $message Error message
     * @param int $statusCode HTTP status code (default 500)
     * @return self
     */
    public static function error(string $message, int $statusCode = 500): self
    {
        return self::json([
            'error' => true,
            'message' => $message,
            'status' => $statusCode,
        ], $statusCode);
    }
    
    /**
     * Create a 404 Not Found response
     * 
     * @param string $message Custom message (optional)
     * @return self
     */
    public static function notFound(string $message = 'Resource not found'): self
    {
        return self::error($message, 404);
    }
    
    /**
     * Create a 400 Bad Request response
     * 
     * @param string $message Error message
     * @return self
     */
    public static function badRequest(string $message): self
    {
        return self::error($message, 400);
    }
    
    /**
     * Create a 201 Created response
     * 
     * @param mixed $data Created resource data
     * @return self
     */
    public static function created($data): self
    {
        return self::json($data, 201);
    }
    
    /**
     * Create a 204 No Content response
     * 
     * @return self
     */
    public static function noContent(): self
    {
        return new self(204, [], '');
    }
    
    /**
     * Set response status code
     * 
     * @param int $statusCode HTTP status code
     * @return self For method chaining
     */
    public function withStatus(int $statusCode): self
    {
        $new = clone $this;
        $new->statusCode = $statusCode;
        return $new;
    }
    
    /**
     * Add a header to the response
     * 
     * @param string $name Header name
     * @param string $value Header value
     * @return self For method chaining
     */
    public function withHeader(string $name, string $value): self
    {
        $new = clone $this;
        $new->headers[$name] = $value;
        return $new;
    }
    
    /**
     * Set response body
     * 
     * @param string $body Response body
     * @return self For method chaining
     */
    public function withBody(string $body): self
    {
        $new = clone $this;
        $new->body = $body;
        return $new;
    }
    
    /**
     * Get status code
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
    
    /**
     * Get all headers
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }
    
    /**
     * Get response body
     */
    public function getBody(): string
    {
        return $this->body;
    }
    
    /**
     * Send the response to the client
     * 
     * This method outputs headers and body. In production:
     * - Use output buffering carefully
     * - Consider streaming for large responses
     * - Handle connection state properly
     */
    public function send(): void
    {
        // Set HTTP status code
        $statusText = self::STATUS_TEXTS[$this->statusCode] ?? 'Unknown';
        header("HTTP/1.1 {$this->statusCode} {$statusText}");
        
        // Set headers
        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }
        
        // Output body
        echo $this->body;
    }
    
    /**
     * Get the status text for a status code
     */
    private function getStatusText(int $statusCode): string
    {
        return self::STATUS_TEXTS[$statusCode] ?? 'Unknown';
    }
}
