<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.activity', [
            'activities' => ActivityLog::query()->with('user:id,name')->latest('id')->paginate(30),
        ]);
    }
}
