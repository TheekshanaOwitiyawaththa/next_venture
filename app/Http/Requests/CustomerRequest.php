<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [];

        // Common rules for all endpoints
        $commonRules = [
            'name' => [
                'string',
                'max:255',
                'min:2',
                'regex:/^[a-zA-Z0-9\s\-_.,()&]+$/',
            ],
            'email' => [
                'email',
                'max:255',
            ],
            'status' => [
                'integer',
                Rule::in([0, 1, 2]),
            ],
        ];

        // Index endpoint rules (query parameters)
        if ($this->isMethod('GET') && $this->routeIs('customers.index')) {
            return [
                'search' => [
                    'sometimes',
                    'string',
                    'max:255',
                    'min:1',
                ],
                'status' => [
                    'sometimes',
                    'integer',
                    Rule::in([0, 1, 2]),
                ],
                'sort_by' => [
                    'sometimes',
                    'string',
                    Rule::in(['id', 'name', 'email', 'status', 'created_at', 'updated_at']),
                ],
                'sort_order' => [
                    'sometimes',
                    'string',
                    Rule::in(['asc', 'desc']),
                ],
                'per_page' => [
                    'sometimes',
                    'integer',
                    'min:1',
                    'max:100',
                ],
            ];
        }

        // Store endpoint rules (all required)
        if ($this->isMethod('POST')) {
            foreach ($commonRules as $field => $fieldRules) {
                $rules[$field] = array_merge(['required'], $fieldRules);
            }
            // Make email unique for new customers
            $rules['email'][] = 'unique:customers,email';
        }

        // Update endpoint rules (all optional)
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            foreach ($commonRules as $field => $fieldRules) {
                $rules[$field] = array_merge(['sometimes', 'required'], $fieldRules);
            }
            // Make email unique for existing customers (excluding current customer)
            $rules['email'][] = Rule::unique('customers', 'email')->ignore($this->route('customer'));
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            // Customer field messages
            'name.required' => 'The customer name is required.',
            'name.string' => 'The customer name must be a valid text.',
            'name.max' => 'The customer name cannot exceed 255 characters.',
            'name.min' => 'The customer name must be at least 2 characters long.',
            'name.regex' => 'The customer name contains invalid characters.',
            
            'email.required' => 'The customer email is required.',
            'email.email' => 'The customer email must be a valid email address.',
            'email.max' => 'The customer email cannot exceed 255 characters.',
            'email.unique' => 'A customer with this email already exists.',
            
            'status.required' => 'The customer status is required.',
            'status.integer' => 'The customer status must be a valid number.',
            'status.in' => 'The customer status must be one of: Pending (0), Active (1), or Inactive (2).',
            
            // Index query parameter messages
            'search.string' => 'The search term must be a valid text.',
            'search.max' => 'The search term cannot exceed 255 characters.',
            'search.min' => 'The search term must be at least 1 character long.',
            
            'sort_by.string' => 'The sort field must be a valid text.',
            'sort_by.in' => 'The sort field must be one of: id, name, email, status, created_at, or updated_at.',
            
            'sort_order.string' => 'The sort order must be a valid text.',
            'sort_order.in' => 'The sort order must be either "asc" or "desc".',
            
            'per_page.integer' => 'The per page value must be a valid number.',
            'per_page.min' => 'The per page value must be at least 1.',
            'per_page.max' => 'The per page value cannot exceed 100.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Only apply custom validation for POST, PUT, PATCH
            if ($this->isMethod('POST') || $this->isMethod('PUT') || $this->isMethod('PATCH')) {
                // Update-specific validations
                if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
                    $customer = $this->route('customer');
                    
                    // Prevent deactivating customers with pending orders
                    if ($this->input('status') === 2) {
                        if ($customer && $customer->orders()->where('status', 'pending')->exists()) {
                            $validator->errors()->add(
                                'status',
                                'Cannot deactivate customers with pending orders.'
                            );
                        }
                    }
                }
            }
        });
    }
}
