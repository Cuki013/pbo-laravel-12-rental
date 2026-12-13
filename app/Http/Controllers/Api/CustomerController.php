<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * GET /api/customers?q=&page=
     */
    public function index(Request $request)
    {
        $customers = Customer::withCount('rentals')
            ->when($request->query('q'), function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('nomor_telepon', 'like', "%{$q}%");
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return CustomerResource::collection($customers);
    }

    public function show(string $id)
    {
        $customer = Customer::withCount('rentals')->findOrFail($id);

        return new CustomerResource($customer);
    }
}
