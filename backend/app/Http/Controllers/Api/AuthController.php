<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendCodeRequest;
use App\Http\Requests\Auth\VerifyCodeRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function sendCode(SendCodeRequest $request): JsonResponse
    {
        $data = $this->auth->sendCode(
            $request->validated('phone'),
            $request->validated('intent'),
        );

        return ApiResponse::success($data, 'Код подтверждения отправлен. В тестовом режиме используйте 0000.');
    }

    public function verifyCode(VerifyCodeRequest $request): JsonResponse
    {
        $user = $this->auth->verifyCode($request->validated());

        return ApiResponse::success(new UserResource($user), 'Вы вошли в систему.');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout();

        return ApiResponse::success(null, 'Вы вышли из системы.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()));
    }
}
