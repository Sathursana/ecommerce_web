<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Transaction;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use ApiResponse;

    public function __construct(private CartService $cart)
    {
    }

    public function index()
    {
        $orders = Order::with(['orderItems.product', 'transaction'])
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->paginate(12);

        return $this->success([
            'items' => collect($orders->items())->map(fn ($o) => $this->orderPayload($o))->values(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show($id)
    {
        $order = Order::with(['orderItems.product', 'transaction'])
            ->where('user_id', Auth::id())
            ->where('id', $id)
            ->first();

        if (! $order) {
            return $this->error('Order not found', 404);
        }

        return $this->success($this->orderPayload($order, true));
    }

    public function store(Request $request)
    {
        $summary = $this->cart->summary(Auth::user());

        if ($summary['count'] < 1) {
            return $this->error('Cart is empty');
        }

        $userId = Auth::id();
        $address = Address::where('user_id', $userId)->where('isdefault', 1)->first();

        if (! $address) {
            $data = $request->validate([
                'name' => 'required|max:100',
                'phone' => 'required|numeric|digits:10',
                'zip' => 'required|numeric|digits:6',
                'state' => 'required',
                'city' => 'required',
                'address' => 'required',
                'locality' => 'required',
                'landmark' => 'required',
                'mode' => 'required|in:cod,card,paypal',
            ]);

            $address = Address::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'zip' => $data['zip'],
                'state' => $data['state'],
                'city' => $data['city'],
                'address' => $data['address'],
                'locality' => $data['locality'],
                'landmark' => $data['landmark'],
                'country' => 'India',
                'user_id' => $userId,
                'isdefault' => true,
            ]);
        } else {
            $request->validate([
                'mode' => 'required|in:cod,card,paypal',
            ]);
        }

        $order = DB::transaction(function () use ($request, $userId, $address, $summary) {
            $order = new Order();
            $order->user_id = $userId;
            $order->subtotal = $summary['subtotal'];
            $order->discount = $summary['discount'];
            $order->tax = $summary['tax'];
            $order->total = $summary['total'];
            $order->name = $address->name;
            $order->phone = $address->phone;
            $order->locality = $address->locality;
            $order->address = $address->address;
            $order->city = $address->city;
            $order->state = $address->state;
            $order->country = $address->country;
            $order->landmark = $address->landmark;
            $order->zip = $address->zip;
            $order->status = 'ordered';
            $order->save();

            foreach ($summary['items'] as $item) {
                OrderItem::create([
                    'product_id' => $item['product_id'],
                    'order_id' => $order->id,
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                ]);
            }

            Transaction::create([
                'user_id' => $userId,
                'order_id' => $order->id,
                'mode' => $request->mode,
                'status' => 'pending',
            ]);

            CartItem::where('user_id', $userId)->delete();

            return $order->load(['orderItems.product', 'transaction']);
        });

        return $this->success($this->orderPayload($order, true), 'Order placed successfully', 201);
    }

    public function cancel($id)
    {
        $order = Order::where('user_id', Auth::id())->where('id', $id)->first();
        if (! $order) {
            return $this->error('Order not found', 404);
        }

        if ($order->status !== 'ordered') {
            return $this->error('Only ordered status can be canceled');
        }

        $order->status = 'canceled';
        $order->canceled_date = now()->toDateString();
        $order->save();

        return $this->success($this->orderPayload($order->fresh(['orderItems.product', 'transaction'])), 'Order canceled');
    }

    private function orderPayload(Order $order, bool $detailed = false): array
    {
        $payload = [
            'id' => $order->id,
            'subtotal' => (float) $order->subtotal,
            'discount' => (float) $order->discount,
            'tax' => (float) $order->tax,
            'total' => (float) $order->total,
            'status' => $order->status,
            'name' => $order->name,
            'phone' => $order->phone,
            'created_at' => $order->created_at,
            'items_count' => $order->orderItems?->sum('quantity') ?? $order->orderItems()->sum('quantity'),
            'transaction' => $order->transaction ? [
                'mode' => $order->transaction->mode,
                'status' => $order->transaction->status,
            ] : null,
        ];

        if ($detailed) {
            $payload['shipping'] = [
                'locality' => $order->locality,
                'address' => $order->address,
                'city' => $order->city,
                'state' => $order->state,
                'country' => $order->country,
                'landmark' => $order->landmark,
                'zip' => $order->zip,
            ];
            $payload['items'] = $order->orderItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'price' => (float) $item->price,
                    'quantity' => (int) $item->quantity,
                    'product' => $item->product ? [
                        'id' => $item->product->id,
                        'name' => $item->product->name,
                        'slug' => $item->product->slug,
                        'image' => $item->product->image ? asset('uploads/products/'.$item->product->image) : null,
                    ] : null,
                ];
            });
        }

        return $payload;
    }
}
