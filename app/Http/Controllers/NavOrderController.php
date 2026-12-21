<?php

namespace App\Http\Controllers;

use App\Support\Navigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NavOrderController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['array', 'max:20'],
            'order.*.*' => ['string', 'max:40'],
        ]);

        $user = $request->user();

        $order = [];
        foreach (array_keys(Navigation::SECTIONS) as $section) {
            $order[$section] = Navigation::order($section, $validated['order'][$section] ?? [], $user);
        }

        $user->forceFill(['nav_order' => $order])->save();

        return response()->json(['order' => $order]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->forceFill(['nav_order' => null])->save();

        $request->session()->flash('status', __('app.nav.reorder_restored'));

        return response()->json(['order' => null]);
    }
}
