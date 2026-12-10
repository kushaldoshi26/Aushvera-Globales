<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function topProducts()
    {
        $topProducts = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->select('products.id', 'products.name', 
                DB::raw('SUM(order_items.quantity) as total_sold'),
                DB::raw('SUM(order_items.quantity * order_items.price) as total_revenue'))
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_sold', 'desc')
            ->limit(10)
            ->get();

        return response()->json(['top_products' => $topProducts]);
    }

    public function topCustomers()
    {
        $topCustomers = Order::select('user_id', 
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total_amount) as total_spent'))
            ->with('user:id,name,email')
            ->groupBy('user_id')
            ->orderBy('total_spent', 'desc')
            ->limit(10)
            ->get();

        return response()->json(['top_customers' => $topCustomers]);
    }

    public function salesReport(Request $request)
    {
        $period = $request->query('period', 'month'); // day, week, month, year

        // Date formatting differs per database (MySQL / Postgres / SQLite).
        [$hour, $date, $month] = match (DB::connection()->getDriverName()) {
            'sqlite' => ["strftime('%H', created_at)", "strftime('%Y-%m-%d', created_at)", "strftime('%Y-%m', created_at)"],
            'pgsql' => ["to_char(created_at, 'HH24')", "to_char(created_at, 'YYYY-MM-DD')", "to_char(created_at, 'YYYY-MM')"],
            default => ["DATE_FORMAT(created_at, '%H')", "DATE_FORMAT(created_at, '%Y-%m-%d')", "DATE_FORMAT(created_at, '%Y-%m')"],
        };

        $query = Order::where('payment_status', 'paid');

        [$since, $bucket] = match ($period) {
            'day' => [today(), $hour],
            'week' => [now()->subDays(7), $date],
            'year' => [now()->subYear(), $month],
            default => [now()->subMonth(), $date], // month
        };

        $data = $query->where('created_at', '>=', $since)
            ->selectRaw("$bucket as period, COUNT(*) as orders, SUM(total_amount) as revenue")
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        return response()->json(['sales_data' => $data, 'period' => $period]);
    }

    /** Build a CSV download. Cells that a spreadsheet would run as a formula are defused. */
    private function csv(string $name, array $header, iterable $rows)
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, $header);
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $row));
        }
        rewind($out);

        return response(stream_get_contents($out))
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="' . $name . '_' . date('Y-m-d') . '.csv"');
    }

    public function exportOrders(Request $request)
    {
        return $this->csv('orders', ['Order ID', 'Customer Name', 'Email', 'Total Amount', 'Status', 'Payment Status', 'Created At'],
            Order::with('user')->orderBy('created_at', 'desc')->get()->map(fn ($o) => [
                $o->id, $o->user->name ?? 'Guest', $o->user->email ?? '', number_format((float) $o->total_amount, 2, '.', ''),
                $o->status, $o->payment_status ?? 'pending', $o->created_at->format('Y-m-d H:i:s'),
            ]));
    }

    public function exportUsers()
    {
        \App\Support\Security::record('customers_exported', 'Customer list downloaded');

        return $this->csv('users', ['ID', 'Name', 'Email', 'Phone', 'City', 'Joined Date'],
            User::where('role', 'user')->orderBy('created_at', 'desc')->get()->map(fn ($u) => [
                $u->id, $u->name, $u->email, $u->phone ?? '', $u->city ?? '', $u->created_at->format('Y-m-d'),
            ]));
    }

    public function exportProducts()
    {
        return $this->csv('products', ['ID', 'Name', 'Category', 'Price', 'Stock', 'Status'],
            Product::with('category')->orderBy('name')->get()->map(fn ($p) => [
                $p->id, $p->name, $p->getRelationValue('category')?->name ?? 'Uncategorized', number_format((float) $p->price, 2, '.', ''), (int) $p->stock,
                $p->stock == 0 ? 'Out of Stock' : ($p->stock < 10 ? 'Low Stock' : 'In Stock'),
            ]));
    }
}
