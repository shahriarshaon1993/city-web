<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ADM-SCR-14 Snapshots tab: "Rebuild all" and "Check now" take no input; `seo.manage` may press them.
 */
class SnapshotActionRequest extends FormRequest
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
