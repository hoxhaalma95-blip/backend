<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    // Shfaq të gjitha porositë
    public function index()
    {
        $orders = Order::with('product')
            ->latest()
            ->get();

        return response()->json($orders);
    }

    // Krijon një porosi të re
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'address' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1',
            'page_type' => 'nullable|in:lined,dotted,sketch',
            'journal_color' => 'nullable|in:purple,black',
            'notes' => 'nullable|string',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if (!$product->is_active) {
            return response()->json([
                'message' => 'This product is not available.'
            ], 422);
        }

        if ($product->stock < $validated['quantity']) {
            return response()->json([
                'message' => 'Not enough products in stock.'
            ], 422);
        }

        $validated['total_price'] =
            $product->price * $validated['quantity'];

        $validated['status'] = 'pending';

        $order = Order::create($validated);

        return response()->json([
            'message' => 'Order placed successfully!',
            'order' => $order
        ], 201);
    }

    // Ndryshon statusin e porosisë
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:accepted,rejected',
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id) {

            $order = Order::with('product')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($order->status !== 'pending') {
                return response()->json([
                    'message' => 'This order has already been processed.'
                ], 422);
            }

            if ($request->status === 'accepted') {

                $product = Product::where('id', $order->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($product->stock < $order->quantity) {
                    return response()->json([
                        'message' => 'Not enough stock to accept this order.'
                    ], 422);
                }

                $product->decrement('stock', $order->quantity);
            }

            $order->update([
                'status' => $request->status,
            ]);

            return response()->json([
                'message' => 'Order status updated successfully!',
                'order' => $order->fresh('product')
            ]);
        });
    }
}
