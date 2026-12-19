<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit(SettingsService $settings)
    {
        return view('settings.edit', ['values' => $settings->all(), 'definitions' => SettingsService::DEFINITIONS]);
    }

    public function update(Request $request, SettingsService $settings, AuditLogger $audit)
    {
        $rules = collect(SettingsService::DEFINITIONS)
            ->map(fn ($d) => ['required', 'integer', "min:{$d[3]}", "max:{$d[4]}"])->all();

        $settings->update($request->validate($rules), $request->user(), $audit);

        return back()->with('success', 'Settings saved.');
    }
}
