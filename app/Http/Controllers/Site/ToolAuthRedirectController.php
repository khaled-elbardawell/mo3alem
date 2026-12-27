<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\General\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ToolAuthRedirectController extends Controller
{
    public function __invoke(Request $request, string $action, string $toolRoute): RedirectResponse
    {
        abort_unless(in_array($action, ['login', 'register'], true), 404);
        $request->session()->put('url.intended', route($toolRoute));

        return redirect()->route($action);
    }
}
