<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $e)
    {
        if ($request->is('api/*')) {
            return $this->renderApiException($request, $e) ?? parent::render($request, $e);
        }

        return parent::render($request, $e);
    }

    protected function renderApiException(Request $request, Throwable $e): ?JsonResponse
    {
        if ($e instanceof ValidationException) {
            return $this->apiValidationException($e);
        }

        if ($e instanceof AuthenticationException) {
            return response()->json([
                'message' => $e->getMessage() ?: 'Unauthenticated.',
                'code' => 'UNAUTHENTICATED',
            ], 401);
        }

        if ($e instanceof NotFoundHttpException) {
            return response()->json([
                'message' => 'Resource not found.',
                'code' => 'NOT_FOUND',
            ], 404);
        }

        if ($e instanceof ModelNotFoundException) {
            return response()->json([
                'message' => 'Resource not found.',
                'code' => 'NOT_FOUND',
            ], 404);
        }

        return null;
    }

    protected function apiValidationException(ValidationException $e): JsonResponse
    {
        $errors = $e->errors();
        $code = 'VALIDATION_ERROR';

        if (isset($errors['email'])) {
            foreach ($errors['email'] as $msg) {
                $lower = strtolower((string) $msg);
                if (str_contains($lower, 'already been taken')
                    || str_contains($lower, 'already registered')
                    || str_contains($lower, 'has already been taken')) {
                    $code = 'EMAIL_ALREADY_IN_USE';
                    break;
                }
            }
        }

        return response()->json([
            'message' => $e->getMessage() ?: 'The given data was invalid.',
            'errors' => $errors,
            'code' => $code,
        ], $e->status);
    }
}
