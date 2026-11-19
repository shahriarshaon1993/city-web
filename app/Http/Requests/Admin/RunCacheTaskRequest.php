<?php

namespace App\Http\Requests\Admin;

use App\Enums\CacheTask;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * CMS-CACHE-005: Admin and Super Admin may run the cache jobs (`maintenance.caches`).
 */
class RunCacheTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canAny(['maintenance.caches', 'maintenance.manage']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'task' => ['required', Rule::enum(CacheTask::class)],
        ];
    }
}
