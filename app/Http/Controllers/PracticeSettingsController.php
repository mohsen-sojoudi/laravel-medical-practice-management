<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePracticeProfileRequest;
use App\Http\Requests\UpdatePracticeSettingsRequest;
use App\Services\PracticeSettingsService;
use Illuminate\Http\JsonResponse;

class PracticeSettingsController extends Controller
{
    public function __construct(private PracticeSettingsService $practiceSettings) {}

    public function showProfile(): JsonResponse
    {
        return response()->json(['data' => $this->practiceSettings->profile()]);
    }

    public function updateProfile(UpdatePracticeProfileRequest $request): JsonResponse
    {
        $profile = $this->practiceSettings->updateProfile(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Practice profile updated successfully.',
            'data' => $profile,
        ]);
    }

    public function showSettings(): JsonResponse
    {
        return response()->json(['data' => $this->practiceSettings->settings()]);
    }

    public function updateSettings(UpdatePracticeSettingsRequest $request): JsonResponse
    {
        $settings = $this->practiceSettings->updateSettings(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'message' => 'Practice settings updated successfully.',
            'data' => $settings,
        ]);
    }
}
