<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LiveTableSearch
{
    public static function respond(Request $request, View $view): View|Response
    {
        if ($request->header('X-Live-Table-Search') !== '1') {
            return $view;
        }

        return response($view->fragment('live-table-search'))
            ->header('Cache-Control', 'private, no-store');
    }
}
