<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\OltConfigJob;
use Illuminate\Http\Request;

class ConfigJobController extends Controller
{
    public function index()
    {
        $jobs = OltConfigJob::with(['device', 'onu'])->latest()->paginate(25);
        return view('network.jobs', compact('jobs'));
    }
}