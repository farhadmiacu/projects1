<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['images' => function ($query) {
            $query->orderBy('sort_order', 'asc');
        }])->latest()->get();
        return view('products.index', compact('products'));
    }

    public function create()
    {
        return view('products.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'price' => 'required|numeric',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048'
        ]);

        $product = Product::create($request->only('title', 'description', 'price'));

        // Handle image upload with sorting
        // Case 1: If image_order is present (from create page if we add sorting there too)
        if ($request->has('image_order')) {
            $imageOrder = $request->input('image_order'); // array of "new" strings
            $newImages = $request->file('images') ?? [];
            $newImageIndex = 0;

            foreach ($imageOrder as $index => $type) {
                if ($type === 'new' && isset($newImages[$newImageIndex])) {
                    $image = $newImages[$newImageIndex];
                    $path = $image->store('products', 'public');
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'sort_order' => $index
                    ]);
                    $newImageIndex++;
                }
            }
        } 
        // Case 2: Fallback if no order provided (standard upload)
        elseif ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('products', 'public');
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $path,
                    'sort_order' => $index
                ]);
            }
        }

        return redirect()->route('products.index')->with('success', 'Product created successfully.');
    }

    public function edit(Product $product)
    {
        $product->load(['images' => function ($query) {
            $query->orderBy('sort_order', 'asc');
        }]);
        return view('products.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'title' => 'required',
            'price' => 'required|numeric',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048'
        ]);

        $product->update($request->only('title', 'description', 'price'));

        // Handle Image Sorting and New Uploads
        if ($request->has('image_order')) {
            $imageOrder = $request->input('image_order'); // Array like ['existing_1', 'new', 'existing_5', 'new']
            $newImages = $request->file('images') ?? [];
            $newImageIndex = 0;
            
            // Loop through the order array
            foreach ($imageOrder as $orderIndex => $identifier) {
                if (str_starts_with($identifier, 'existing_')) {
                    // Update sort order for existing image
                    $imageId = str_replace('existing_', '', $identifier);
                    $product->images()->where('id', $imageId)->update(['sort_order' => $orderIndex]);
                } elseif ($identifier === 'new' && isset($newImages[$newImageIndex])) {
                    // Add new image at this specific position
                    $image = $newImages[$newImageIndex];
                    $path = $image->store('products', 'public');
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'sort_order' => $orderIndex
                    ]);
                    $newImageIndex++;
                }
            }
        } elseif ($request->hasFile('images')) {
            // Fallback: Append new images at the end if strict ordering fails or isn't provided
            $maxOrder = $product->images()->max('sort_order') ?? -1;
            foreach ($request->file('images') as $image) {
                $path = $image->store('products', 'public');
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $path,
                    'sort_order' => ++$maxOrder
                ]);
            }
        }

        return redirect()->route('products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        // Delete images from storage
        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->image_path);
        }
        $product->delete();
        return redirect()->route('products.index')->with('success', 'Product deleted successfully.');
    }

    public function deleteImage($id)
    {
        $image = ProductImage::findOrFail($id);
        Storage::disk('public')->delete($image->image_path);
        $image->delete();
        return response()->json(['success' => true]);
    }
}
