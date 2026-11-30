<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

class UpdateOperatingHourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        $hour = $this->route('operatingHour');
        $branchId = $hour?->branch_id;

        return [
            'day_of_week' => [
                'required',
                'integer',
                'between:0,6',
                Rule::unique('operating_hours', 'day_of_week')
                    ->ignore($hour?->id)
                    ->where(fn ($query) => $query->where('branch_id', $branchId)),
            ],
            'open_time' => ['nullable', 'date_format:H:i'],
            'close_time' => ['nullable', 'date_format:H:i'],
            'is_open' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (!$this->boolean('is_open')) {
                    return;
                }

                if (!$this->input('open_time') || !$this->input('close_time')) {
                    $validator->errors()->add('open_time', 'Open and close times are required when the day is open.');
                    return;
                }

                if ($this->input('close_time') <= $this->input('open_time')) {
                    $validator->errors()->add(
                        'close_time',
                        'Close time must be later than open time. Overnight hours are not supported in one record; split them across the relevant day records.',
                    );
                }
            },
        ];
    }
}
