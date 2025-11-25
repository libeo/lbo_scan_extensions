<?php

namespace Libeo\LboScanExtensions\Request;

use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

class ScanRequest implements ServerRequestInterface
{
    private array $parsedBody;

    public function __construct(array $parsedBody)
    {
        $this->parsedBody = $parsedBody;
    }

    public function getParsedBody(): mixed
    {
        return $this->parsedBody;
    }

    public function getProtocolVersion(): string { return '1.1'; }
    public function withProtocolVersion(string $version): MessageInterface { return $this; }
    public function getHeaders(): array { return []; }
    public function hasHeader(string $name): bool { return false; }
    public function getHeader(string $name): array { return []; }
    public function getHeaderLine(string $name): string { return ''; }
    public function withHeader(string $name, $value): MessageInterface { return $this; }
    public function withAddedHeader(string $name, $value): MessageInterface { return $this; }
    public function withoutHeader(string $name): MessageInterface { return $this; }
    public function getBody(): StreamInterface { return null; }
    public function withBody($body): MessageInterface { return $this; }
    public function getRequestTarget(): string { return ''; }
    public function withRequestTarget(string $requestTarget): RequestInterface { return $this; }
    public function getMethod(): string { return 'POST'; }
    public function withMethod(string $method): RequestInterface { return $this; }
    public function getUri(): UriInterface { return null; }
    public function withUri($uri, bool $preserveHost = false): RequestInterface { return $this; }
    public function getServerParams(): array { return []; }
    public function getCookieParams(): array { return []; }
    public function withCookieParams(array $cookies): ServerRequestInterface { return $this; }
    public function getQueryParams(): array { return []; }
    public function withQueryParams(array $query): ServerRequestInterface { return $this; }
    public function getUploadedFiles(): array { return []; }
    public function withUploadedFiles(array $uploadedFiles): ServerRequestInterface { return $this; }
    public function withParsedBody($data): ServerRequestInterface { return $this; }
    public function getAttributes(): array { return []; }
    public function getAttribute(string $name, $default = null) { return $default; }
    public function withAttribute(string $name, $value): ServerRequestInterface { return $this; }
    public function withoutAttribute(string $name): ServerRequestInterface { return $this; }
}