<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, BoardController $board): View
    {
        $project = Project::home($request->user());

        if (! $project) {
            return view('home');
        }

        return $board->show($request, $project)->with('home', true);
    }
}
