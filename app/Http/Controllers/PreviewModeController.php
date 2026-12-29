<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreviewModeController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $validated = $request->validate([
            'mode' => ['required', 'in:internal,admin'],
        ]);

        if ($validated['mode'] === 'internal') {
            $request->session()->put('preview_role', 'pimpinan');
        } else {
            $request->session()->forget('preview_role');
        }

        return back();
    }
}
