<?php

namespace App\Http\Requests\Admin;

use App\Queries\Admin\SystemStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ADM-SCR-18: Super Admin only (`maintenance.manage`). The secret must not be a word a real
 * page could use, because visiting `/{secret}` grants the bypass; a letter and a digit and ten
 * characters keep it clear of every slug.
 */
class EnableMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('maintenance.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:300'],
            'retry_minutes' => ['required', 'integer', Rule::in(SystemStatus::RETRY_CHOICES)],
            'secret' => ['required', 'string', 'regex:/^(?=.*\d)(?=.*[A-Za-z])[A-Za-z0-9-]{10,60}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['retry_minutes' => 'expected return time', 'secret' => 'bypass secret'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Write the message visitors will read.',
            'message.max' => 'Keep the message to 300 characters or fewer.',
            'secret.required' => 'Enter a bypass secret, or use the generate button.',
            'secret.regex' => 'Use 10 to 60 letters, digits or dashes, with at least one letter and one digit.',
        ];
    }
}
