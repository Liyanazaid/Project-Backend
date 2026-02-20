<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PropertyController extends Controller
{
    /**
     * List all properties: Accessible by everyone (Customer, Employee, Manager, Admin)
     */
    public function index(Request $request)
    {
        $query = Property::query();

        if ($request->filled('search')){
            $search = $request->search;
            $query->where(function($q) use ($search){
                $q->where('title', 'ILIKE', "%{$search}%")
                ->orWhere('address', 'ILIKE', "%{$search}%");
            });
        }

        if ($request->filled('type')){
            $query->where('type', $request->type);
        }

        $properties = $query->latest()->get();

        return response()->json([
            'status'=> 'success',
            'data' => $properties,
        ], 200);

        $properties = Property::latest()->get();

        // Using a map to apply the currency formatting consistently
        $data = $properties->map(function ($property) {
            return $this->formatProperty($property);
        });

        return response()->json($data);
    }

    /**
     * View single property: Accessible by everyone
     */
    public function show($id)
    {
        $property = Property::findOrFail($id);
        return response()->json($this->formatProperty($property));
    }

    /**
     * Create property: Admin and Manager only
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // RBAC: Only Admin and Manager can create
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['message' => 'Unauthorized: Only Managers or Admins can create properties'], 403);
        }

        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'type'        => 'required|in:sale,monthly_rental,short_rental',
            'price'       => 'nullable|numeric',
            'address'     => 'required|string',
        ]);

        $property = Property::create([
            'title'       => $request->title,
            'description' => $request->description,
            'type'        => $request->type,
            'price'       => $request->price,
            'address'     => $request->address,
            'user_id'     => $user->id, // Track who created it
        ]);

        return response()->json([
            'message' => 'Property created successfully',
            'data'    => $this->formatProperty($property)
        ], 201);
    }

    /**
     * Update property: Admin and Manager only
     */
    public function update(Request $request, $id)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $property = Property::findOrFail($id);

        // RBAC check
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->validate([
            'title'   => 'sometimes|required|string',
            'type'    => 'sometimes|required|in:sale,monthly_rental,short_rental',
            'price'   => 'nullable|numeric',
            'address' => 'sometimes|required|string',
        ]);

        $property->update($request->all());

        return response()->json([
            'message' => 'Property updated successfully',
            'data'    => $this->formatProperty($property)
        ]);
    }

    /**
     * Delete property: Admin only
     */
    public function destroy($id)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Strict RBAC: Only Admin can delete
        if ($user->role !== 'admin') {
            return response()->json(['message' => 'Forbidden: Only Admin can delete properties'], 403);
        }

        $property = Property::findOrFail($id);
        $property->delete();

        return response()->json(['message' => 'Property deleted successfully']);
    }

    /**
     * Helper function to format the output consistently
     */
    private function formatProperty($property)
    {
        $item = $property->toArray();
        $item['price_formatted'] = 'RM ' . number_format((float)$property->price, 2, '.', ',');
        return $item;
    }
}