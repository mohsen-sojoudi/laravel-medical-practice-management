<?php

namespace App\Http\Controllers;

use App\Services\PracticeSettingsService;
use Illuminate\Http\Request;

class BrandingSettingsController extends Controller
{
    public function __construct(private PracticeSettingsService $settings) {}

    public function edit()
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);

        return view('settings.branding', [
            'branding' => $this->settings->settings()['branding'],
        ]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'practice_name_fa' => ['nullable', 'string', 'max:150'],
            'practice_name_en' => ['nullable', 'string', 'max:150'],
            'doctor_name_fa' => ['nullable', 'string', 'max:150'],
            'doctor_name_en' => ['nullable', 'string', 'max:150'],
            'subtitle_fa' => ['required', 'string', 'max:150'],
            'subtitle_en' => ['required', 'string', 'max:150'],
        ]);

        $this->settings->updateSettings(['branding' => $data], $request->user());

        return redirect()->route('settings.branding.edit')
            ->with('success', __('ui.branding_saved'));
    }
}
