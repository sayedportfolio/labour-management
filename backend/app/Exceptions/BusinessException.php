<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BusinessException extends Exception
{
    protected $errors;
    protected $errorCode;
    protected $httpStatusCode;
    protected $userMessage;

    // Common error codes and their user-friendly messages
    const ERROR_CODES = [
        'VALIDATION_FAILED' => [
            'message' => 'The provided data is invalid. Please check your input.',
            'status' => 422
        ],
        'RESOURCE_NOT_FOUND' => [
            'message' => 'The requested resource was not found.',
            'status' => 404
        ],
        'UNAUTHORIZED_ACCESS' => [
            'message' => 'You do not have permission to access this resource.',
            'status' => 403
        ],
        'INSUFFICIENT_PERMISSIONS' => [
            'message' => 'You do not have sufficient permissions for this action.',
            'status' => 403
        ],
        'INVALID_CREDENTIALS' => [
            'message' => 'The provided credentials are incorrect.',
            'status' => 401
        ],
        'ACCOUNT_INACTIVE' => [
            'message' => 'Your account is currently inactive.',
            'status' => 403
        ],
        'DATA_INTEGRITY_ERROR' => [
            'message' => 'Data integrity error occurred.',
            'status' => 400
        ],
        'SUBSCRIPTION_EXPIRED' => [
            'message' => 'Your subscription has expired. Please renew to continue.',
            'status' => 402
        ],
        'FEATURE_NOT_AVAILABLE' => [
            'message' => 'This feature is not available in your current plan.',
            'status' => 402
        ],
        'QUOTA_EXCEEDED' => [
            'message' => 'You have exceeded your usage quota.',
            'status' => 402
        ],
        'DUPLICATE_ENTRY' => [
            'message' => 'This record already exists.',
            'status' => 409
        ],
        'OPERATION_FAILED' => [
            'message' => 'The operation could not be completed.',
            'status' => 500
        ],
        'SERVICE_UNAVAILABLE' => [
            'message' => 'Service is temporarily unavailable. Please try again later.',
            'status' => 503
        ],
    ];

    public function __construct(
        string $message = "",
        array $errors = [],
        $errorCode = 'OPERATION_FAILED',
        $httpStatusCode = null,
        ?\Throwable $previous = null
    ) {
        $this->errors = $errors;

        // Handle case where third parameter might be an integer (old code)
        if (is_int($errorCode)) {
            $this->errorCode = 'OPERATION_FAILED';
            $this->httpStatusCode = $errorCode;
        } else if ($errorCode instanceof \Throwable) {
            // Handle case where third parameter might be the previous exception (old code)
            $this->errorCode = 'OPERATION_FAILED';
            $this->httpStatusCode = null;
            $previous = $errorCode;
        } else {
            $this->errorCode = $errorCode;
            // Set user-friendly message and status code
            $errorConfig = self::ERROR_CODES[$errorCode] ?? self::ERROR_CODES['OPERATION_FAILED'];
            $this->userMessage = $errorConfig['message'];
            $this->httpStatusCode = $httpStatusCode ?? $errorConfig['status'];
        }

        // If we didn't set userMessage from errorCode, set it here
        if (!isset($this->userMessage)) {
            $errorConfig = self::ERROR_CODES['OPERATION_FAILED'];
            $this->userMessage = $errorConfig['message'];
            $this->httpStatusCode = $httpStatusCode ?? $errorConfig['status'];
        }

        // Use custom message if provided, otherwise use user-friendly message
        $finalMessage = !empty($message) ? $message : $this->userMessage;

        parent::__construct($finalMessage, 0, $previous);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getUserMessage(): string
    {
        return $this->userMessage;
    }

    public function render(Request $request): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $this->userMessage,
            'error_code' => $this->errorCode,
            'timestamp' => now()->toISOString(),
        ];

        // Include detailed errors if available
        if (!empty($this->errors)) {
            $response['errors'] = $this->errors;
        }

        // Include debug information in development
        if (config('app.debug')) {
            if ($this->getPrevious()) {
                $response['debug'] = [
                    'file' => $this->getFile(),
                    'line' => $this->getLine(),
                    'trace' => $this->getTraceAsString(),
                    'previous_message' => $this->getPrevious()->getMessage()
                ];
            } else {
                $response['debug'] = [
                    'file' => $this->getFile(),
                    'line' => $this->getLine(),
                    'trace' => $this->getTraceAsString()
                ];
            }
        }

        return response()->json($response, $this->httpStatusCode);
    }
}
