<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Normalizes every API response to a single envelope:
 * `{ success: bool, message?: string, data?: mixed, errors?: object }`.
 *
 * Legacy admin controllers still return `status: 'success'|'error'`;
 * this middleware translates that key so clients see one contract.
 * Exception-rendered responses use the canonical shape directly.
 */
final class NormalizeApiEnvelope
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response instanceof JsonResponse) {
            return $response;
        }

        $data = $response->getData(true);

        if (! is_array($data) || ! array_key_exists('status', $data) || array_key_exists('success', $data)) {
            return $response;
        }

        if ($data['status'] !== 'success' && $data['status'] !== 'error') {
            return $response;
        }

        $data['success'] = $data['status'] === 'success';
        unset($data['status']);

        return response()->json($data, $response->getStatusCode());
    }
}
