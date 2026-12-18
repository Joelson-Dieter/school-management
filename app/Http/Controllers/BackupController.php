<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Backup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BackupController extends Controller
{
    public function index(): View
    {
        return view('system.backups', ['b' => Backup::status()]);
    }

    public function run(Request $request): RedirectResponse
    {
        if (Backup::status()['running']) {
            return back()->with('error', 'A backup is already running. Wait for it to finish.');
        }

        $userId = $request->user()->id;

        Audit::note('security_check', 'Started a backup by hand');

        // Runs after the page has loaded, so you are not left waiting on a blank screen
        app()->terminating(fn () => Backup::run('manual', true, $userId));

        return back()->with('success', 'The backup has started. It can take a few minutes. Refresh this page to see the result.');
    }

    public function verify(): RedirectResponse
    {
        [$ok, $message] = Backup::verifyLatest();

        return back()->with($ok ? 'success' : 'error', $message);
    }
}