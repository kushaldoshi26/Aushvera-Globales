<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{



    public function dashboard()
    {
        $totalOrders = \App\Models\Order::count();
        $totalRevenue = \App\Models\Order::where('payment_status', 'paid')->sum('total_amount');
        $pendingOrders = \App\Models\Order::where('status', 'pending')->count();
        $totalProducts = \App\Models\Product::count();
        $lowStockProducts = \App\Models\Product::where('stock', '<', 10)->where('stock', '>', 0)->count();
        $outOfStockProducts = \App\Models\Product::where('stock', 0)->count();
        
        // Today's stats
        $todayOrders = \App\Models\Order::whereDate('created_at', today())->count();
        $todayRevenue = \App\Models\Order::whereDate('created_at', today())
            ->where('payment_status', 'paid')->sum('total_amount');
        
        // Monthly revenue (last 6 months)
        $format = match (DB::connection()->getDriverName()) {
            'sqlite' => ["strftime('%Y-%m', created_at)", "strftime('%Y-%m-%d', created_at)"],
            'pgsql' => ["to_char(created_at, 'YYYY-MM')", "to_char(created_at, 'YYYY-MM-DD')"],
            default => ["DATE_FORMAT(created_at, '%Y-%m')", "DATE_FORMAT(created_at, '%Y-%m-%d')"],
        };
        [$monthFormat, $dayFormat] = $format;

        $monthlyRevenue = \App\Models\Order::where('payment_status', 'paid')
            ->where('created_at', '>=', now()->subMonths(6))
            ->selectRaw("$monthFormat as month, SUM(total_amount) as revenue")
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Daily sales (last 30 days)
        $dailySales = \App\Models\Order::where('payment_status', 'paid')
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw("$dayFormat as date, SUM(total_amount) as revenue, COUNT(*) as orders")
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Exact last 7 days counts for bar chart
        $last7DaysOrders = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $count = \App\Models\Order::whereDate('created_at', $date)->count();
            $last7DaysOrders[] = $count;
        }

        // New customers per month for the last 6 months (oldest first).
        $monthlyUsers = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->startOfMonth()->subMonths($i);
            $monthlyUsers[] = User::where('role', 'user')
                ->where('created_at', '>=', $start)
                ->where('created_at', '<', $start->copy()->addMonth())
                ->count();
        }

        // Recent Orders
        $recentOrders = \App\Models\Order::with('user')->latest()->take(5)->get();

        // Status counts
        $statusCounts = [
            'pending' => \App\Models\Order::where('status', 'pending')->count(),
            'processing' => \App\Models\Order::where('status', 'processing')->count(),
            'shipped' => \App\Models\Order::where('status', 'shipped')->count(),
            'delivered' => \App\Models\Order::where('status', 'delivered')->count(),
            'cancelled' => \App\Models\Order::where('status', 'cancelled')->count(),
        ];

        // Top Selling Products
        $topSellingProducts = \App\Models\OrderItem::selectRaw('product_id, SUM(quantity) as sold')
            ->groupBy('product_id')
            ->orderByDesc('sold')
            ->take(5)
            ->with('product')
            ->get()
            ->map(function($item) {
                return [
                    'id' => $item->product_id,
                    'name' => $item->product->name ?? 'Unknown',
                    'sold' => (int) $item->sold
                ];
            });

        return response()->json([
            'total_users' => User::where('role', 'user')->count(),
            'total_orders' => $totalOrders,
            'total_revenue' => (float) $totalRevenue,
            'pending_orders' => $pendingOrders,
            'total_products' => $totalProducts,
            'low_stock_products' => $lowStockProducts,
            'out_of_stock_products' => $outOfStockProducts,
            'today_orders' => $todayOrders,
            'today_revenue' => (float) $todayRevenue,
            'monthly_revenue' => $monthlyRevenue,
            'daily_sales' => $dailySales,
            'daily_orders' => $last7DaysOrders,
            'monthly_users' => $monthlyUsers,
            'recent_orders' => $recentOrders,
            'status_counts' => $statusCounts,
            'top_selling_products' => $topSellingProducts,
        ]);
    }

    public function users()
    {
        $users = User::withCount('orders')
            ->latest()
            ->get()
            ->map(function($user) {
                return [
                    'id'          => $user->id,
                    'name'        => $user->name,
                    'email'       => $user->email,
                    'phone'       => $user->phone,
                    'role'        => $user->role,
                    'role_label'  => match($user->role) {
                        'super_admin' => 'Super Admin',
                        'admin'       => 'Admin',
                        default       => 'Customer',
                    },
                    'is_active'   => $user->is_active,
                    'orders_count'=> $user->orders_count,
                    'created_at'  => $user->created_at,
                    'last_login_at' => $user->last_login_at,
                ];
            });

        // Summary counts
        $summary = [
            'total'       => $users->count(),
            'customers'   => $users->where('role', 'user')->count(),
            'admins'      => $users->whereIn('role', ['admin', 'super_admin'])->count(),
        ];

        return response()->json(['users' => $users, 'summary' => $summary]);
    }

    public function getUser($id)
    {
        $user = User::withCount('orders')->findOrFail($id);
        return response()->json(['user' => $user]);
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);
        abort_if($user->role !== 'user' && auth()->user()->role !== 'super_admin', 403, 'Only Super Admin can edit admins.');

        $validated = $request->validate([
            'name'     => 'sometimes|string|max:255',
            'email'    => 'sometimes|email|unique:users,email,' . $id,
            'phone'    => 'nullable|string|max:20',
            'city'     => 'nullable|string|max:100',
            'state'    => 'nullable|string|max:100',
            'pincode'  => 'nullable|string|max:10',
            'address'  => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $user->update($validated);
        return response()->json(['message' => 'User updated successfully', 'user' => $user]);
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        abort_if($user->is_deletable === false || $user->id === auth()->id(), 403, 'This account cannot be deleted.');
        abort_if($user->role !== 'user' && auth()->user()->role !== 'super_admin', 403, 'Only Super Admin can delete admins.');
        $user->delete();
        return response()->json(['message' => 'User deleted successfully']);
    }

    public function reviews(Request $request)
    {
        $reviews = Review::with(['user', 'product'])
            ->when($request->status, function($query) use ($request) {
                if ($request->status === 'approved') return $query->where('is_approved', true);
                if ($request->status === 'pending') return $query->where('is_approved', false);
            })
            ->latest()
            ->paginate(20);

        return response()->json($reviews);
    }

    public function updateReviewStatus(Request $request, $id)
    {
        $request->validate([
            'is_approved' => 'required|boolean'
        ]);

        $review = Review::findOrFail($id);
        $review->update([
            'is_approved' => $request->is_approved
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review status updated successfully.',
            'data' => $review
        ]);
    }

    public function deleteReview($id)
    {
        $review = Review::findOrFail($id);
        $review->delete();

        return response()->json([
            'success' => true,
            'message' => 'Review deleted successfully.'
        ]);
    }

    public function loginHistory()
    {
        $history = DB::table('login_history')
            ->leftJoin('users', 'login_history.user_id', '=', 'users.id')
            ->select(
                DB::raw("COALESCE(users.name, 'Deleted User') as name"),
                DB::raw("COALESCE(users.email, 'N/A') as email"),
                DB::raw("COALESCE(users.role, 'N/A') as role"),
                'login_history.login_time',
                'login_history.ip_address',
                'login_history.login_method',
                'login_history.user_agent'
            )
            ->orderBy('login_history.login_time', 'desc')
            ->limit(500)
            ->get();
        return response()->json($history);
    }

    /**
     * Admin: list orders with pagination, filters and export
     */
    public function orders(Request $request)
    {
        $perPage = (int) $request->query('per_page', 20);
        $status = $request->query('status');
        $search = $request->query('search');
        $sortBy = $request->query('sort_by', 'created_at');
        $sortOrder = $request->query('sort_order') === 'asc' ? 'asc' : 'desc';
        $sortBy = in_array($sortBy, ['id', 'created_at', 'total_amount', 'status', 'payment_status'], true) ? $sortBy : 'created_at';
        $perPage = max(1, min(100, $perPage));

        $query = \App\Models\Order::with('user', 'items.product');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
            })->orWhere('id', $search);
        }

        $totalFound = $query->count();
        $orders = $query->orderBy($sortBy, $sortOrder)->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Orders retrieved successfully',
            'total_found' => $totalFound,
            'data' => $orders->items(),
            'pagination' => [
                'total' => $orders->total(),
                'per_page' => $orders->perPage(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
            ]
        ], 200);
    }

    public function showOrder($id)
    {
        $order = \App\Models\Order::with(['user', 'items.product'])->find($id);

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id'             => $order->id,
                'total_amount'   => $order->total_amount,
                'status'         => $order->status,
                'payment_status' => $order->payment_status ?? 'pending',
                'payment_method' => $order->payment_method,
                'transaction_id' => $order->transaction_id,
                'user'           => $order->user ? [
                    'id'    => $order->user->id,
                    'name'  => $order->user->name,
                    'email' => $order->user->email,
                    'phone' => $order->user->phone,
                ] : null,
                'items'          => $order->items->map(function ($item) {
                    return [
                        'id'         => $item->id,
                        'product_id' => $item->product_id,
                        'product'    => $item->product ? ['id' => $item->product->id, 'name' => $item->product->name] : null,
                        'quantity'   => $item->quantity,
                        'price'      => $item->price,
                    ];
                }),
                'created_at' => $order->created_at,
                'updated_at' => $order->updated_at,
            ]
        ], 200);
    }

    public function getOrder($id)
    {
        return $this->showOrder($id);
    }

    public function updateOrderStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:pending,processing,shipped,delivered,cancelled']);
        $order = \App\Models\Order::findOrFail($id);
        if ($order->status === 'cancelled' && $request->status !== 'cancelled') {
            return response()->json(['success' => false, 'message' => 'A cancelled order cannot be reopened.'], 422);
        }
        if ($request->status === 'cancelled' && $order->status !== 'cancelled') {
            try {
                app(\App\Services\OrderService::class)->cancelOrder($order); // also restores stock
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
        } else {
            $paid = $request->status === 'delivered' && $order->payment_method === 'cod' ? ['payment_status' => 'paid'] : [];
            $order->update(['status' => $request->status] + $paid);
        }
        return response()->json(['success' => true, 'message' => 'Order status updated', 'data' => $order]);
    }

}
