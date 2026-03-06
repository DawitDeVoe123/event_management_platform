<?php

namespace App\Modules\Registration\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'first_name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-zA-Z\s]+$/'
            ],
            'last_name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-zA-Z\s]+$/'
            ],
            'username' => [
                'nullable',
                'string',
                'min:3',
                'max:50',
                'alpha_dash',
                'unique:users,username'
            ],
            'email' => [
                'required',
                'string',
                'email:rfc,dns',
                'max:255',
                'unique:users,email'
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
            ],
            'user_type' => [
                'required',
                'string',
                'in:attendee,event_creator'
            ],
            'age' => [
                'nullable',
                'integer',
                'min:18',
                'max:120'
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20'
            ],
            'organization_name' => [
                'nullable',
                'string',
                'max:255'
            ],
            'tax_id' => [
                'nullable',
                'string',
                'max:50'
            ],
            'terms' => [
                'required',
                'accepted'
            ]
        ];
    }

    public function messages()
    {
        return [
            'first_name.regex' => 'First name may only contain letters and spaces.',
            'last_name.regex' => 'Last name may only contain letters and spaces.',
            'username.alpha_dash' => 'Username may only contain letters, numbers, dashes and underscores.',
            'username.unique' => 'This username is already taken.',
            'age.min' => 'You must be at least 18 years old to register.',
            'user_type.required' => 'Please select an account type.',
            'user_type.in' => 'Invalid account type selected.',
            'terms.accepted' => 'You must accept the terms and conditions.',
            'password.uncompromised' => 'This password has been exposed in data breaches. Please choose a different password.'
        ];
    }

    public function attributes()
    {
        return [
            'first_name' => 'first name',
            'last_name' => 'last name',
            'username' => 'username',
            'email' => 'email address',
            'password' => 'password',
            'user_type' => 'account type',
            'age' => 'age',
            'terms' => 'terms and conditions'
        ];
    }

    /**
     * Prepare the data for validation
     */
    protected function prepareForValidation()
    {
        $this->merge([
            'email' => strtolower($this->email),
        ]);

        if ($this->has('username') && $this->username) {
            $this->merge([
                'username' => strtolower($this->username)
            ]);
        }
    }
}