<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Product::query()->orderBy('id')->paginate(20));
    }

    public function store(ProductRequest $request): JsonResponse
    {
        return response()->json(['data' => Product::create($request->validated())], 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(['data' => $product]);
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());

        return response()->json(['data' => $product->refresh()]);
    }

    public function destroy(Request $request, Product $product): Response
    {
        abort_unless($request->user()->is_admin, 403);
        $product->delete();

        return response()->noContent();
    }
}
