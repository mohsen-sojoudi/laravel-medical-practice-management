<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReplaceDoctorWorkingHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'working_hours' => ['present', 'array', 'max:42'],
            'working_hours.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'working_hours.*.starts_at' => ['required', 'date_format:H:i'],
            'working_hours.*.ends_at' => ['required', 'date_format:H:i', 'after:working_hours.*.starts_at'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $items = $this->input('working_hours', []);
            if (! is_array($items)) {
                return;
            }
            $groups = [];
            foreach ($items as $index => $item) {
                if (! isset($item['day_of_week'], $item['starts_at'], $item['ends_at'])) {
                    continue;
                }
                $groups[(int) $item['day_of_week']][] = [
                    'index' => $index,
                    'start' => $item['starts_at'],
                    'end' => $item['ends_at'],
                ];
            }
            foreach ($groups as $ranges) {
                usort($ranges, fn ($a, $b) => strcmp($a['start'], $b['start']));
                for ($i = 1; $i < count($ranges); $i++) {
                    if ($ranges[$i]['start'] < $ranges[$i - 1]['end']) {
                        $validator->errors()->add(
                            "working_hours.{$ranges[$i]['index']}.starts_at",
                            'Working-hour intervals on the same day cannot overlap.'
                        );
                    }
                }
            }
        });
    }
}
