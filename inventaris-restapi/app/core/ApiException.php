<?php

final class ApiException extends RuntimeException
{
    private int $status;
    private array $details;
    private array $headers;

    public function __construct(int $status, string $message, array $details = [], array $headers = [])
    {
        parent::__construct($message, $status);
        $this->status = $status;
        $this->details = $details;
        $this->headers = $headers;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function details(): array
    {
        return $this->details;
    }

    public function headers(): array
    {
        return $this->headers;
    }
}