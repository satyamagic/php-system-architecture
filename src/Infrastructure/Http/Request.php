<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

/**
 * Request - HTTP request abstraction
 * 
 * Wraps PHP's global request variables ($_GET, $_POST, $_SERVER, etc.)
 * providing a clean, testable interface for accessing request data.
 * 
 * This abstraction allows:
 * - Testing without modifying superglobals
 * - Type-safe access to request data
 * - Consistent API across different entry points
 * - Framework independence
 * 
 * In production systems, consider using PSR-7 (HttpMessage interface)
 * or a more feature-rich request object with validation, file uploads,
 * content negotiation, etc.
 */
final class Request
{
    private string $method;
    private string $uri;
    private array $query;
    private array $post;
    private array $server;
    private array $headers;
    private ?string $rawBody;
    
    /**
     * Create a new Request instance
     * 
     * @param string $method HTTP method (GET, POST, etc.)
     * @param string $uri Request URI
     * @param array $query Query string parameters
     * @param array $post POST data
     * @param array $server Server variables
     * @param string|null $rawBody Raw request body
     */
    public function __construct(
        string $method,
        string $uri,
        array $query = [],
        array $post = [],
        array $server = [],
        ?string $rawBody = null
    ) {
        $this->method = strtoupper($method);
        $this->uri = $uri;
        $this->query = $query;
        $this->post = $post;
        $this->server = $server;
        $this->rawBody = $rawBody;
        $this->headers = $this->extractHeaders($server);
    }
    
    /**
     * Create Request from PHP superglobals
     * 
     * Factory method for creating Request from current PHP environment
     */
    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        
        // Get raw body for POST/PUT/PATCH requests
        $rawBody = null;
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $rawBody = file_get_contents('php://input');
        }
        
        return new self(
            $method,
            $uri,
            $_GET,
            $_POST,
            $_SERVER,
            $rawBody
        );
    }
    
    /**
     * Get HTTP method
     */
    public function getMethod(): string
    {
        return $this->method;
    }
    
    /**
     * Get request URI (path + query string)
     */
    public function getUri(): string
    {
        return $this->uri;
    }
    
    /**
     * Get the path component of the URI (without query string)
     */
    public function getPath(): string
    {
        $path = parse_url($this->uri, PHP_URL_PATH);
        return $path !== false ? $path : '/';
    }
    
    /**
     * Get query parameter by name
     * 
     * @param string $key Parameter name
     * @param mixed $default Default value if parameter doesn't exist
     * @return mixed Parameter value or default
     */
    public function query(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }
    
    /**
     * Get all query parameters
     */
    public function allQuery(): array
    {
        return $this->query;
    }
    
    /**
     * Get POST parameter by name
     * 
     * @param string $key Parameter name
     * @param mixed $default Default value if parameter doesn't exist
     * @return mixed Parameter value or default
     */
    public function post(string $key, $default = null)
    {
        return $this->post[$key] ?? $default;
    }
    
    /**
     * Get all POST parameters
     */
    public function allPost(): array
    {
        return $this->post;
    }
    
    /**
     * Get request header by name (case-insensitive)
     * 
     * @param string $key Header name
     * @param mixed $default Default value if header doesn't exist
     * @return mixed Header value or default
     */
    public function header(string $key, $default = null)
    {
        $key = strtolower($key);
        return $this->headers[$key] ?? $default;
    }
    
    /**
     * Get all headers
     */
    public function allHeaders(): array
    {
        return $this->headers;
    }
    
    /**
     * Get server variable
     * 
     * @param string $key Server variable name
     * @param mixed $default Default value if variable doesn't exist
     * @return mixed Server variable value or default
     */
    public function server(string $key, $default = null)
    {
        return $this->server[$key] ?? $default;
    }
    
    /**
     * Get raw request body
     */
    public function getRawBody(): ?string
    {
        return $this->rawBody;
    }
    
    /**
     * Get parsed JSON body
     * 
     * @return array|null Parsed JSON as array, or null if invalid
     */
    public function getJsonBody(): ?array
    {
        if ($this->rawBody === null) {
            return null;
        }
        
        $decoded = json_decode($this->rawBody, true);
        
        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }
    
    /**
     * Check if request is GET
     */
    public function isGet(): bool
    {
        return $this->method === 'GET';
    }
    
    /**
     * Check if request is POST
     */
    public function isPost(): bool
    {
        return $this->method === 'POST';
    }
    
    /**
     * Check if request is PUT
     */
    public function isPut(): bool
    {
        return $this->method === 'PUT';
    }
    
    /**
     * Check if request is DELETE
     */
    public function isDelete(): bool
    {
        return $this->method === 'DELETE';
    }
    
    /**
     * Check if request expects JSON response
     */
    public function expectsJson(): bool
    {
        $accept = $this->header('accept', '');
        return str_contains($accept, 'application/json');
    }
    
    /**
     * Check if request content type is JSON
     */
    public function isJson(): bool
    {
        $contentType = $this->header('content-type', '');
        return str_contains($contentType, 'application/json');
    }
    
    /**
     * Extract HTTP headers from server variables
     * 
     * PHP stores headers in $_SERVER with HTTP_ prefix and uppercase names
     */
    private function extractHeaders(array $server): array
    {
        $headers = [];
        
        foreach ($server as $key => $value) {
            // HTTP headers start with HTTP_
            if (str_starts_with($key, 'HTTP_')) {
                // Convert HTTP_ACCEPT_LANGUAGE to accept-language
                $headerName = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$headerName] = $value;
            }
            
            // Special case headers that don't have HTTP_ prefix
            if (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'])) {
                $headerName = strtolower(str_replace('_', '-', $key));
                $headers[$headerName] = $value;
            }
        }
        
        return $headers;
    }
}
