<?php

namespace App\Http;

use App\Actions\Commerce\CommercialConflict;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ApiErrorResponse
{
    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/v1', 'api/v1/*')) {
            return null;
        }

        $status = match (true) {
            $exception instanceof AuthenticationException => 401,
            $exception instanceof MissingAbilityException => 403,
            $exception instanceof CommercialConflict => 409,
            $exception instanceof ValidationException => 422,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };
        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

        [$code, $message] = match ($status) {
            400 => ['MALFORMED_JSON', 'El cuerpo JSON es inválido.'],
            401 => ['UNAUTHENTICATED', 'Autenticación requerida.'],
            403 => ['FORBIDDEN', 'Operación no autorizada.'],
            404 => ['RESOURCE_NOT_FOUND', 'Producto o ruta no encontrados.'],
            405 => ['METHOD_NOT_ALLOWED', 'Método HTTP no permitido.'],
            409 => $exception instanceof CommercialConflict
                ? [$exception->errorCode, $exception->getMessage()]
                : ['CONFLICT', 'La operación entra en conflicto con el estado actual.'],
            415 => ['UNSUPPORTED_MEDIA_TYPE', 'Envíe el cuerpo como application/json.'],
            422 => ['VALIDATION_FAILED', 'Revise los datos enviados.'],
            429 => ['RATE_LIMITED', 'Demasiadas solicitudes.'],
            default => ['INTERNAL_ERROR', 'No fue posible completar la solicitud.'],
        };

        if ($status === 401) {
            $headers['WWW-Authenticate'] = 'Bearer';
        }

        return response()->json([
            'message' => $message,
            'code' => $code,
            'errors' => $status === 422 && $exception instanceof ValidationException ? (object) $exception->errors() : (object) [],
        ], $status, $headers + ['Cache-Control' => 'private, no-store']);
    }
}
