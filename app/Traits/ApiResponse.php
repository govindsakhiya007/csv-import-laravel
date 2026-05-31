<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

trait ApiResponse
{
    /**
     * Success response.
     */
    protected function successResponse(
        mixed $data = null,
        string $message = 'Success',
        int $status = Response::HTTP_OK,
        array $meta = []
    ): JsonResponse {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if (!empty($meta)) {
            $response['meta'] = $meta;
        }

        return response()->json(
            $response,
            $status
        );
    }

    /**
     * Error response.
     */
    protected function errorResponse(
        string $message = 'Something went wrong.',
        int $status = Response::HTTP_BAD_REQUEST,
        mixed $errors = null
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json(
            $response,
            $status
        );
    }

    /**
     * Created response.
     */
    protected function createdResponse(
        mixed $data = null,
        string $message = 'Created successfully.'
    ): JsonResponse {
        return $this->successResponse(
            data: $data,
            message: $message,
            status: Response::HTTP_CREATED
        );
    }

    /**
     * Accepted response.
     */
    protected function acceptedResponse(
        mixed $data = null,
        string $message = 'Accepted.'
    ): JsonResponse {
        return $this->successResponse(
            data: $data,
            message: $message,
            status: Response::HTTP_ACCEPTED
        );
    }

    /**
     * No content response.
     */
    protected function noContentResponse()
    {
        return response()->noContent();
    }
}