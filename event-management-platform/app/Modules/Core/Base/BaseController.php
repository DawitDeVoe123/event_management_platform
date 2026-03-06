<?php

namespace App\Modules\Core\Base;

use Illuminate\Foundation\Http\Kernel;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as IlluminateController;

abstract class BaseController extends IlluminateController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Success response method for API.
     */
    protected function sendResponse($data, string $message = '', int $code = 200): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => $message,
        ], $code);
    }

    /**
     * Error response method for API.
     */
    protected function sendError(string $message, array $errors = [], int $code = 404): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $code);
    }

    /**
     * Success response with pagination.
     */
    protected function sendPaginatedResponse($data, string $message = ''): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data->items(),
            'pagination' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
            ],
            'message' => $message,
        ]);
    }
}
