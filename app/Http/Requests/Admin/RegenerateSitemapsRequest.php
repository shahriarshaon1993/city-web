<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ADM-SCR-14 Sitemaps tab: "Regenerate" takes no input; `seo.manage` may press it.
 */
class RegenerateSitemapsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('seo.manage');
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
