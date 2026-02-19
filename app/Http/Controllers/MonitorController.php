<?php

namespace App\Http\Controllers;

use App\Models\Monitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonitorController extends Controller
{
    public function index()
    {
        $monitors = Auth::user()->monitors()
            ->withCount('logs')
            ->with(['logs' => fn($q) => $q->latest()->limit(1)])
            ->latest()
            ->paginate(20);

        return view('monitors.index', compact('monitors'));
    }

    public function create()
    {
        return view('monitors.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'url'            => 'required|url|max:2048',
            'selector'       => 'nullable|string|max:500',
            'check_interval' => 'required|in:hourly,daily,weekly',
            'notify_email'   => 'nullable|boolean',
        ]);

        $validated['user_id']      = Auth::id();
        $validated['notify_email'] = $request->boolean('notify_email', true);

        $monitor = Monitor::create($validated);

        return redirect()
            ->route('monitors.show', $monitor)
            ->with('success', "Monitor \"{$monitor->name}\" created! We'll check it on schedule.");
    }

    public function show(Monitor $monitor)
    {
        $this->authorize('view', $monitor);

        $logs = $monitor->logs()->latest()->paginate(30);

        return view('monitors.show', compact('monitor', 'logs'));
    }

    public function edit(Monitor $monitor)
    {
        $this->authorize('update', $monitor);

        return view('monitors.edit', compact('monitor'));
    }

    public function update(Request $request, Monitor $monitor)
    {
        $this->authorize('update', $monitor);

        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'url'            => 'required|url|max:2048',
            'selector'       => 'nullable|string|max:500',
            'check_interval' => 'required|in:hourly,daily,weekly',
            'notify_email'   => 'nullable|boolean',
            'is_active'      => 'nullable|boolean',
        ]);

        $validated['notify_email'] = $request->boolean('notify_email', true);
        $validated['is_active']    = $request->boolean('is_active', true);

        $monitor->update($validated);

        return redirect()
            ->route('monitors.show', $monitor)
            ->with('success', 'Monitor updated successfully.');
    }

    public function destroy(Monitor $monitor)
    {
        $this->authorize('delete', $monitor);

        $name = $monitor->name;
        $monitor->delete();

        return redirect()
            ->route('monitors.index')
            ->with('success', "Monitor \"{$name}\" deleted.");
    }
}
