<?php

namespace App\Http\Controllers;

use App\Support\Alerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function dismiss(Request $request): JsonResponse
    {
        $request->validate(['key' => ['nullable', 'string', 'max:100']]);
        Alerts::dismiss($request->user(), $request->input('key'));

        return response()->json(['count' => Alerts::for($request->user())->count()]);
    }
}
