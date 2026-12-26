<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookSinkController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        if (! app()->environment(['local', 'testing'])) {
            abort(404);
        }

        Log::info('Local webhook sink received event', $request->all());

        return ApiResponse::success(['received' => true], 'Событие принято локальной имитацией.');
    }
}
