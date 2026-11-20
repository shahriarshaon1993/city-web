<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * SEO-REN-06 "Render now": one or more addresses (paths such as /projects/lakeview, at most 100 like one
 * GitHub dispatch). `seo.manage` may press it. "Rebuild all" and "Check now" take no input and use
 * `SnapshotActionRequest`.
 */
class RenderSnapshotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('seo.manage');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'paths' => ['required', 'array', 'min:1', 'max:100'],
            'paths.*' => ['required', 'string', 'max:500', 'starts_with:/', 'not_regex:/^\/\//'],
        ];
    }

    public function messages(): array
    {
        return [
            'paths.*.starts_with' => 'Each address must be a path such as /projects/lakeview.',
        ];
    }
}
