<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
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
            'price' => [
                'numeric',
                'min:0.01',
                'max:999999.99',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
            'stock' => [
                'integer',
                'min:0',
                'max:999999',
            ],
            'status' => [
                'integer',
                Rule::in([0, 1, 2]),
            ],
        ];

        // Index endpoint rules (query parameters)
        if ($this->isMethod('GET') && $this->routeIs('products.index')) {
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
                    Rule::in(['id', 'name', 'price', 'stock', 'status', 'created_at', 'updated_at']),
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
        }

        // Update endpoint rules (all optional)
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            foreach ($commonRules as $field => $fieldRules) {
                $rules[$field] = array_merge(['sometimes', 'required'], $fieldRules);
            }
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            // Product field messages
            'name.required' => 'The product name is required.',
            'name.string' => 'The product name must be a valid text.',
            'name.max' => 'The product name cannot exceed 255 characters.',
            'name.min' => 'The product name must be at least 2 characters long.',
            'name.regex' => 'The product name contains invalid characters.',
            
            'price.required' => 'The product price is required.',
            'price.numeric' => 'The product price must be a valid number.',
            'price.min' => 'The product price must be at least $0.01.',
            'price.max' => 'The product price cannot exceed $999,999.99.',
            'price.regex' => 'The product price must be in valid currency format.',
            
            'stock.required' => 'The product stock quantity is required.',
            'stock.integer' => 'The product stock must be a whole number.',
            'stock.min' => 'The product stock cannot be negative.',
            'stock.max' => 'The product stock cannot exceed 999,999 units.',
            
            'status.required' => 'The product status is required.',
            'status.integer' => 'The product status must be a valid number.',
            'status.in' => 'The product status must be one of: Pending (0), Active (1), or Inactive (2).',
            
            // Index query parameter messages
            'search.string' => 'The search term must be a valid text.',
            'search.max' => 'The search term cannot exceed 255 characters.',
            'search.min' => 'The search term must be at least 1 character long.',
            
            'sort_by.string' => 'The sort field must be a valid text.',
            'sort_by.in' => 'The sort field must be one of: id, name, price, stock, status, created_at, or updated_at.',
            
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
                // High-value product validation
                if ($this->input('price') && $this->input('stock')) {
                    if ($this->input('price') > 1000 && $this->input('stock') < 10) {
                        $validator->errors()->add(
                            'stock',
                            'High-value products should have at least 10 units in stock.'
                        );
                    }
                }

                // Update-specific validations
                if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
                    $product = $this->route('product');
                    
                    // Prevent setting stock to 0 for active products with pending orders
                    if ($this->input('stock') === 0 && $this->input('status') === 1) {
                        if ($product && $product->orderItems()->where('status', 'pending')->exists()) {
                            $validator->errors()->add(
                                'stock',
                                'Cannot set stock to 0 for active products with pending orders.'
                            );
                        }
                    }

                    // Prevent deactivating products with pending orders
                    if ($this->input('status') === 2) {
                        if ($product && $product->orderItems()->where('status', 'pending')->exists()) {
                            $validator->errors()->add(
                                'status',
                                'Cannot deactivate products with pending orders.'
                            );
                        }
                    }
                }
            }
        });
    }
}
