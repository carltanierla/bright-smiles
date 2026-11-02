<?php

namespace App\Http\Controllers;

use App\Models\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductServiceController extends Controller
{
    public function index(): JsonResponse
    {
        // Fetch all services, optionally order them
        $services = ProductService::orderBy('id', 'asc')->get();
        
        return response()->json($services);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            // Requires the name, ensures it is a string, limits length, and prevents duplicates
            'name' => 'required|string|max:255|unique:product_services,name',
        ]);

        $service = ProductService::create($validated);

        return response()->json([
            'message' => 'Product/Service successfully added.',
            'data' => $service
        ], 201);
    }
}