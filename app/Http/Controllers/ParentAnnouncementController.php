<?php

namespace App\Http\Controllers;

use App\Support\Notify\Announcer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParentAnnouncementController extends Controller
{
    /**
     * The parent notice board.
     */
    public function index(Request $request): View
    {
        return view('portal.announcements', [
            'announcements' => Announcer::boardFor($request->user(), 50),
        ]);
    }
}