<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicContactRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'regex:/^(?:\p{Lu}[\p{Ll}]*(?:[\'-]\p{Lu}?[\p{Ll}]+)*|\p{Ll}+(?:[\'-]\p{Ll}+)*|\p{Lu}+(?:[\'-]\p{Lu}+)*)(?:\s+(?:\p{Lu}[\p{Ll}]*(?:[\'-]\p{Lu}?[\p{Ll}]+)*|\p{Ll}+(?:[\'-]\p{Ll}+)*|\p{Lu}+(?:[\'-]\p{Lu}+)*))*$/u'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'name.regex' => 'Please enter a valid name using letters, spaces, apostrophes, or hyphens only.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please provide a valid email address.',
            'message.required' => 'Please enter your message.',
        ];
    }
}
