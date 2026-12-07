<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class HandleApiExceptions
{
    public function render($request, Throwable $exception)
    {
        $status = 500;
        $message = 'Something went wrong.';
        $errors = null;

        if ($exception instanceof ValidationException) {
            $status = 422;
            $message = 'The given data was invalid.';
            $errors = $exception->errors();
        } elseif ($exception instanceof AuthenticationException) {
            $status = 401;
            $message = 'Unauthenticated.';
        } elseif ($exception instanceof AuthorizationException) {
            $status = 403;
            $message = 'You are not allowed to perform this action.';
        } elseif ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
            $status = 404;
            $message = 'The requested resource was not found.';
        } elseif ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $message = $exception->getMessage() ?: 'The request could not be completed.';
        }

        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], $status);
    }
}
