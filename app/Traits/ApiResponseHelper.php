<?php

namespace App\Traits;

use Exception;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 *
 * @property-read array STATUS_CODES Códigos de estado permitidos:
 * - SUCCESS (200)
 * - CREATED (201)
 * - NO_CONTENT (204)
 * - BAD_REQUEST (400)
 * - UNAUTHORIZED (401)
 * - FORBIDDEN (403)
 * - NOT_FOUND (404)
 * - SERVER_ERROR (500)
 */
trait ApiResponseHelper
{
    /**
     * Códigos de estado predefinidos.
     * Valores permitidos:
     * - SUCCESS => 200
     * - CREATED => 201
     * - NO_CONTENT => 204
     * - BAD_REQUEST => 400
     * - UNAUTHORIZED => 401
     * - FORBIDDEN => 403
     * - NOT_FOUND => 404
     * - SERVER_ERROR => 500
     */
    const STATUS_CODES = [
        'SUCCESS' => 200,
        'CREATED' => 201,
        'NO_CONTENT' => 204,
        'BAD_REQUEST' => 400,
        'UNAUTHORIZED' => 401,
        'FORBIDDEN' => 403,
        'NOT_FOUND' => 404,
        'SERVER_ERROR' => 500,
    ];

    /**
     * Devuelve una respuesta JSON de éxito.
     *
     * @param mixed $body Datos principales de la respuesta.
     * @param string $message Mensaje descriptivo de la respuesta.
     * @param string $status Tipo de estado (por defecto SUCCESS).
     * @return JsonResponse
     */
    public function success($body = [], string $message = '', string $status = 'SUCCESS'): JsonResponse
    {
        $code = self::STATUS_CODES[$status] ?? self::STATUS_CODES['SUCCESS'];
        return self::sendResponse($code, $message, $body);
    }

    /**
     * Devuelve una respuesta JSON estándar.
     *
     * @param int $code Código HTTP de la respuesta.
     * @param string $message Mensaje descriptivo de la respuesta.
     * @param mixed $body Datos principales de la respuesta.
     * @param array $error Detalles del error (opcional).
     * @return JsonResponse
     */
    public function sendResponse(int $code, string $message = '', $body = '', array $error = ['code' => 0, 'message' => '']): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'message' => $message,
            'body' => $body,
            'error' => $error,
        ], $code);
    }

    /**
     * Realiza un rollback de la transacción y lanza una excepción con una respuesta JSON de error.
     *
     * @param Exception $e Excepción capturada.
     * @param string $message Mensaje descriptivo del error.
     * @param string $status Tipo de estado de error (por defecto SERVER_ERROR).
     * @throws HttpResponseException
     */
    public function rollback(Exception $e, string $message = '', string $status = 'SERVER_ERROR'): void
    {
        DB::rollBack();
        self::throw($e, $message, $status);
    }

    /**
     * Lanza una excepción con una respuesta JSON de error.
     *
     * @param Exception $e Excepción capturada.
     * @param string $message Mensaje descriptivo del error.
     * @param string $status Tipo de estado de error (por defecto SERVER_ERROR).
     * @throws HttpResponseException
     */
    public function throw(Exception $e, string $message = '', string $status = 'SERVER_ERROR'): void
    {
        Log::error($e->getMessage(), ['exception' => $e]);

        $errorDetails = [
            'code' => $e->getCode() ?: self::STATUS_CODES[$status],
            'message' => $e->getMessage() ?: $message,
        ];

        throw new HttpResponseException(
            self::sendResponse(self::STATUS_CODES[$status], '', '', $errorDetails)
        );
    }

    /**
     * Devuelve una respuesta JSON de error.
     *
     * @param string $message Mensaje descriptivo del error.
     * @param string $status Tipo de estado de error (por defecto SERVER_ERROR).
     * @param array|null $error Detalles adicionales del error.
     * @return JsonResponse
     */
    public function error(string $message = '', string $status = 'SERVER_ERROR', array $error = null): JsonResponse
    {
        $code = self::STATUS_CODES[$status] ?? self::STATUS_CODES['SERVER_ERROR'];
        $errorDetails = $error ?? [];

        return self::sendResponse($code, $message, '', $errorDetails);
    }
}
