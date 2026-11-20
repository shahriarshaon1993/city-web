<?php

namespace App\Http\Requests\Internal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * SEO-REN-05: the shape of one snapshot upload. `page` is the JSON text of the Inertia page object
 * exactly as the site returned it; `body` is the SSR markup, at most 2 MB. The caller is authenticated by
 * its signature (`VerifySnapshotSignature`), not by a user.
 */
class StoreSnapshotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:500', 'starts_with:/'],
            'page' => ['required', 'string'],
            'body' => ['required', 'string'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $limit = (int) config('snapshots.max_body_bytes');

                if (strlen((string) $this->input('body')) > $limit) {
                    $validator->errors()->add('body', 'The body is larger than '.($limit / 1024 / 1024).' MB.');
                }
            },
        ];
    }
}
