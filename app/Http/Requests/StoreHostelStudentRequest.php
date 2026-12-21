<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreHostelStudentRequest extends FormRequest
{
    public const MIN_STAY_MINUTES = 60;

    private const NAME = 'regex:/^(?=.*\p{L})[\p{L}\s.\'()\-]+$/u';

    private const TOWN = 'regex:/^(?=.*\p{L})[\p{L}\s.\'\-]+$/u';

    private const STUDENT_ID = 'regex:/^[A-Za-z0-9]+(?:[\/\-_. ]+[A-Za-z0-9]+)*$/';

    private const PHONE_CHARS = 'regex:/^[+\d][\d\s\-()]*$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->only([
            'student_name', 'student_id', 'home_town', 'phone', 'emergency_contact_name', 'emergency_contact_phone',
        ]))->map(fn ($value) => is_string($value) ? trim($value) : $value)->all());
    }

    public function rules(): array
    {
        return [
            'student_name' => ['required', 'string', 'max:150', self::NAME],
            'student_id' => ['required', 'string', 'min:3', 'max:50', self::STUDENT_ID],
            'check_in_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'check_out_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:check_in_date'],
            'check_out_time' => ['required', 'date_format:H:i'],
            'home_town' => ['required', 'string', 'max:120', self::TOWN],
            'phone' => ['required', 'string', 'max:20', self::PHONE_CHARS],
            'emergency_contact_name' => ['required', 'string', 'max:150', self::NAME],
            'emergency_contact_phone' => ['required', 'string', 'max:20', self::PHONE_CHARS],
            'website' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $this->validateSriLankanPhone($validator, 'phone');
                $this->validateSriLankanPhone($validator, 'emergency_contact_phone');

                if ($validator->errors()->hasAny(['check_in_date', 'check_in_time', 'check_out_date', 'check_out_time'])) {
                    return;
                }

                $tz = config('reservations.display_timezone', 'Asia/Colombo');
                $checkIn = Carbon::parse($this->input('check_in_date').' '.$this->input('check_in_time'), $tz);
                $checkOut = Carbon::parse($this->input('check_out_date').' '.$this->input('check_out_time'), $tz);

                if ($checkIn->lessThanOrEqualTo(now($tz))) {
                    $validator->errors()->add('check_in_time', 'Check-in must be in the future.');
                } elseif ($checkOut->lessThanOrEqualTo($checkIn)) {
                    $validator->errors()->add('check_out_time', 'Check-out must be after check-in.');
                } elseif ($checkIn->diffInMinutes($checkOut) < self::MIN_STAY_MINUTES) {
                    $validator->errors()->add(
                        'check_out_time',
                        'Check-out must be at least '.self::MIN_STAY_MINUTES.' minutes after check-in.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'student_name.regex' => 'Enter a name using letters only. Numbers are not allowed.',
            'emergency_contact_name.regex' => 'Enter a contact name using letters only. Numbers are not allowed.',
            'home_town.regex' => 'Enter a town name using letters only.',
            'student_id.min' => 'Enter a valid student ID, for example NB/IT/2026/045.',
            'student_id.regex' => 'Enter a valid student ID, for example NB/IT/2026/045. A dash on its own is not allowed.',
            'phone.regex' => 'Enter a Sri Lankan phone number using digits only, for example 077 123 4567.',
            'emergency_contact_phone.regex' => 'Enter a Sri Lankan contact number using digits only, for example 071 765 4321.',
        ];
    }

    public function attributes(): array
    {
        return [
            'student_name' => 'student name',
            'student_id' => 'student ID',
            'check_in_date' => 'check-in date',
            'check_in_time' => 'check-in time',
            'check_out_date' => 'check-out date',
            'check_out_time' => 'check-out time',
            'home_town' => 'home town',
            'phone' => 'phone number',
            'emergency_contact_name' => 'emergency contact name',
            'emergency_contact_phone' => 'emergency contact number',
        ];
    }

    private function validateSriLankanPhone(Validator $validator, string $field): void
    {
        if ($validator->errors()->has($field)) {
            return;
        }

        $value = (string) $this->input($field);
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        $valid = (bool) preg_match('/^0\d{9}$/', $digits) || (bool) preg_match('/^94\d{9}$/', $digits);
        if ($valid) {
            return;
        }

        $validator->errors()->add(
            $field,
            $field === 'phone'
                ? 'Enter a valid Sri Lankan phone number with 10 digits, for example 077 123 4567.'
                : 'Enter a valid Sri Lankan contact number with 10 digits, for example 071 765 4321.'
        );
    }
}
