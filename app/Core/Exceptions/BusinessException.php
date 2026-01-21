<?php

namespace App\Core\Exceptions;

use Exception;

class BusinessException extends Exception
{
    /**
     * @var string
     */
    protected $customMessage;

    /**
     * @var int
     */
    protected $httpStatusCode;

    /**
     * @var array
     */
    protected $errorData;

    public function __construct(
        string $message = 'Business Logic Error',
        int $httpStatusCode = 400,
        array $errorData = [],
        Exception $previous = null
    ) {
        parent::__construct($message, $httpStatusCode, $previous);

        $this->customMessage = $message;
        $this->httpStatusCode = $httpStatusCode;
        $this->errorData = $errorData;
    }

    /**
     * Get custom message
     */
    public function getCustomMessage(): string
    {
        return $this->customMessage;
    }

    /**
     * Get HTTP status code
     */
    public function getHttpStatusCode(): int
    {
        return $this->httpStatusCode;
    }

    /**
     * Get error data
     */
    public function getErrorData(): array
    {
        return $this->errorData;
    }

    /**
     * Render the exception as a JSON response
     */
    public function render()
    {
        return response()->json([
            'status' => false,
            'message' => $this->customMessage,
            'errors' => $this->errorData,
        ], $this->httpStatusCode);
    }
}
