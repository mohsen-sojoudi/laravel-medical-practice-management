<?php

namespace App\Http\Controllers;

use App\Services\ReportsService;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    public function __construct(private ReportsService $reports) {}

    private function filters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'status' => ['nullable', 'string', 'max:20'],
        ]);
    }

    public function dashboard(Request $request)
    {
        return response()->json(['data' => $this->reports->dashboard($this->filters($request))]);
    }

    public function appointments(Request $request)
    {
        return response()->json(['data' => $this->reports->appointments($this->filters($request))]);
    }

    public function financial(Request $request)
    {
        return response()->json(['data' => $this->reports->financial($this->filters($request))]);
    }

    public function patients(Request $request)
    {
        return response()->json(['data' => $this->reports->patients($this->filters($request))]);
    }

    public function doctors(Request $request)
    {
        return response()->json(['data' => $this->reports->doctors($this->filters($request))]);
    }
}
