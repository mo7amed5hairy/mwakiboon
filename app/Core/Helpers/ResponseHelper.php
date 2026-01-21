<?php

namespace App\Core\Helpers;

class ResponseHelper
{
    /**
     * Format success response
     */
    public static function success($data = null, string $message = 'Success', int $code = 200): array
    {
        return [
            'status' => true,
            'message' => $message,
            'data' => $data,
            'code' => $code,
        ];
    }

    /**
     * Format error response
     */
    public static function error(string $message = 'Error', $errors = null, int $code = 400): array
    {
        $response = [
            'status' => false,
            'message' => $message,
            'code' => $code,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return $response;
    }

    /**
     * Format paginated response
     */
    public static function paginated($items, $total, $perPage, $currentPage, string $message = 'Success'): array
    {
        return [
            'status' => true,
            'message' => $message,
            'data' => $items,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => ceil($total / $perPage),
                'from' => ($currentPage - 1) * $perPage + 1,
                'to' => min($currentPage * $perPage, $total),
                'has_more' => $currentPage < ceil($total / $perPage),
            ],
        ];
    }

    /**
     * Format validation error
     */
    public static function validationError(array $errors, string $message = 'Validation failed'): array
    {
        return [
            'status' => false,
            'message' => $message,
            'errors' => $errors,
            'code' => 422,
        ];
    }
}
