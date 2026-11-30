<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait ApiResponse
{
    /**
     * Return a standardized success JSON response.
     */
    protected function successResponse(mixed $data, string $message, int $status = 200): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => $data,
            'status' => $status,
        ], $status);
    }

    /**
     * Return a standardized 201 Created JSON response.
     */
    protected function createdResponse(mixed $data, string $message): JsonResponse
    {
        return $this->successResponse($data, $message, 201);
    }

    /**
     * Return a standardized 200 OK JSON response for deleted resources.
     */
    protected function deletedResponse(string $message): JsonResponse
    {
        return $this->successResponse(null, $message, 200);
    }

    /**
     * Return a standardized paginated JSON response.
     *
     * @param  array<string, mixed>  $extra
     */
    protected function paginatedResponse(
        LengthAwarePaginator $paginator,
        string $message,
        ?callable $mapper = null,
        array $extra = []
    ): JsonResponse {
        $collection = $paginator->getCollection();
        $items = $mapper !== null
            ? $collection->map($mapper)->values()->all()
            : $collection->values()->all();

        $payload = array_merge([
            'message' => $message,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
                'last' => $paginator->url($paginator->lastPage()),
            ],
        ], $extra, [
            'status' => 200,
        ]);

        return response()->json($payload, 200);
    }

    /**
     * Return a standardized error JSON response.
     *
     * @param  array<string, mixed>|null  $errors
     */
    protected function errorResponse(string $message, int $status, ?array $errors = null): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => $errors !== null ? ['errors' => $errors] : null,
            'status' => $status,
        ], $status);
    }

    /**
     * Resolve and clamp the per-page query parameter between 1 and $max.
     */
    protected function resolvePerPage(Request $request, int $default = 10, int $max = 100): int
    {
        $perPage = (int) $request->query('per_page', $default);

        if ($perPage <= 0) {
            return $default;
        }

        return min($perPage, $max);
    }
}
