<?php

namespace App\Http\Controllers;

use App\Support\Alerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function seen(Request $request): JsonResponse
    {
        Alerts::markSeen($request->user());

        return response()->json(['ok' => true]);
    }
}
