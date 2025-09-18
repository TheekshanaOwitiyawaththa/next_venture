<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Http\Resources\CustomerResource;
use App\Http\Requests\CustomerRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CustomerController extends Controller
{
    /**
     * Display a listing of customers.
     */
    public function index(CustomerRequest $request): JsonResponse
    {
        $query = Customer::query();

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        // Sort functionality
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $customers = $query->paginate($perPage);

        $customersData = $customers->items();
        $formattedCustomers = collect($customersData)->map(function ($customer) {
            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'status' => $customer->status,
                'status_label' => $customer->status_label,
                'status_color' => $customer->status_color,
                'status_class' => $customer->status_class,
                'created_at' => $customer->created_at?->toISOString(),
                'updated_at' => $customer->updated_at?->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $formattedCustomers,
            'pagination' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
                'from' => $customers->firstItem(),
                'to' => $customers->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created customer.
     */
    public function store(CustomerRequest $request): JsonResponse
    {
        $customer = Customer::create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully',
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'status' => $customer->status,
                'status_label' => $customer->status_label,
                'status_color' => $customer->status_color,
                'status_class' => $customer->status_class,
                'created_at' => $customer->created_at?->toISOString(),
                'updated_at' => $customer->updated_at?->toISOString(),
            ]
        ], 201);
    }

    /**
     * Display the specified customer.
     */
    public function show(Customer $customer): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'status' => $customer->status,
                'status_label' => $customer->status_label,
                'status_color' => $customer->status_color,
                'status_class' => $customer->status_class,
                'created_at' => $customer->created_at?->toISOString(),
                'updated_at' => $customer->updated_at?->toISOString(),
            ]
        ]);
    }

    /**
     * Update the specified customer.
     */
    public function update(CustomerRequest $request, Customer $customer): JsonResponse
    {
        $customer->update($request->validated());

        $updatedCustomer = $customer->fresh();
        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully',
            'data' => [
                'id' => $updatedCustomer->id,
                'name' => $updatedCustomer->name,
                'email' => $updatedCustomer->email,
                'status' => $updatedCustomer->status,
                'status_label' => $updatedCustomer->status_label,
                'status_color' => $updatedCustomer->status_color,
                'status_class' => $updatedCustomer->status_class,
                'created_at' => $updatedCustomer->created_at?->toISOString(),
                'updated_at' => $updatedCustomer->updated_at?->toISOString(),
            ]
        ]);
    }

    /**
     * Remove the specified customer.
     */
    public function destroy(Customer $customer): JsonResponse
    {
        // Check if customer has orders
        if ($customer->orders()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete customer that has orders. Consider setting status to inactive instead.'
            ], 422);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully'
        ]);
    }

    /**
     * Get customer status options.
     */
    public function statusOptions(): JsonResponse
    {
        $statuses = config('customer.statuses');
        
        return response()->json([
            'success' => true,
            'data' => $statuses
        ]);
    }
}
