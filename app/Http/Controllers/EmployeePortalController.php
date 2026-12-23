<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EmployeePortalController extends Controller
{
    public function show(Request $request): View
    {
        $employee = $request->user()->employee()->with(['department:id,name', 'designation:id,title'])->firstOrFail();
        Gate::authorize('view', $employee);

        return view('portal.show', compact('employee'));
    }
}
