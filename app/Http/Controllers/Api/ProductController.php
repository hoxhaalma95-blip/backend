<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    // Disku ku ruhen fotot: 'public' lokalisht, 's3' (bucket) online
    private function disk(): string
    {
        return config('filesystems.media', 'public');
    }

    // Shfaq produktet dhe fotografitë e tyre
    public function index()
    {
        return response()->json(
            Product::with('images')->latest()->get()
        );
    }

    // Shfaq një produkt
    public function show($id)
    {
        $product = Product::with('images')->findOrFail($id);

        return response()->json($product);
    }

    // Shton produkt të ri
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:20480',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:20480',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')
                ->store('products', $this->disk());
        }

        $validated['slug'] = Str::slug($validated['name'])
            . '-' . Str::uuid();

        $product = Product::create($validated);

        // Ruaj fotografitë shtesë
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('products/gallery', $this->disk());

                $product->images()->create([
                    'image_path' => $path,
                ]);
            }
        }

        return response()->json([
            'message' => 'Product created successfully!',
            'product' => $product->load('images'),
        ], 201);
    }

    // Përditëson produktin
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:255',
            'price' => 'sometimes|required|numeric|min:0',
            'stock' => 'sometimes|required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:20480',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:20480',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk($this->disk())->delete($product->image);
            }

            $validated['image'] = $request->file('image')
                ->store('products', $this->disk());
        }

        if (isset($validated['name'])) {
            $validated['slug'] = Str::slug($validated['name'])
                . '-' . Str::uuid();
        }

        $product->update($validated);

        // Shto fotografi të reja pa fshirë ato ekzistuese
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('products/gallery', $this->disk());

                $product->images()->create([
                    'image_path' => $path,
                ]);
            }
        }

        return response()->json([
            'message' => 'Product updated successfully!',
            'product' => $product->load('images'),
        ]);
    }

    // Fshin një fotografi shtesë
    public function deleteImage($id)
    {
        $image = \App\Models\ProductImage::findOrFail($id);

        Storage::disk($this->disk())->delete($image->image_path);

        $image->delete();

        return response()->json([
            'message' => 'Image deleted successfully!',
        ]);
    }

    // Fshin produktin
    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        foreach ($product->images as $image) {
            Storage::disk($this->disk())->delete($image->image_path);
        }

        if ($product->image) {
            Storage::disk($this->disk())->delete($product->image);
        }

        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully!',
        ]);
    }
}