<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\Banner;
use App\Models\Product;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\ContactMail;

class WebController extends Controller
{
    public function home()
    {
        try {
            $products = Product::active()->with('category')
                ->latest()
                ->take(4)
                ->get();
        } catch (\Exception $e) {
            $products = collect();
        }

        // Live banners drive the home carousel; with none, the classic hero is shown.
        try {
            $banners = Banner::live()->get();
        } catch (\Exception $e) {
            $banners = collect();
        }

        return view('frontend.home', compact('products', 'banners'));
    }

    public function about()
    {
        return view('frontend.about');
    }

    public function philosophy()
    {
        return view('frontend.philosophy');
    }

    public function ritual()
    {
        return view('frontend.ritual');
    }

    public function contact()
    {
        return view('frontend.contact');
    }

    public function contactPost(StoreContactRequest $request)
    {
        $validated = $request->validated();

        // Send email to admin/support
        try {
            Mail::to(config('app.admin_email', 'admin@aushvera.com'))
                ->send(new ContactMail($validated));

            return back()->with('contact_success', 'Thank you for reaching out! We\'ll get back to you soon.');
        } catch (\Exception $e) {
            // Log the error but don't show it to user
            \Log::error('Contact form email failed: ' . $e->getMessage());

            return back()->withInput()->withErrors(['message' => 'We could not send your message right now. Please email us directly.']);
        }
    }

    public function products(Request $request)
    {
        $query = Product::active()->with('category');

        if ($request->filled('search')) {
            $term = '%' . addcslashes(mb_strtolower(trim((string) $request->query('search'))), '%_\\') . '%';
            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$term]);
        }
        if ($request->filled('category')) {
            $query->where('category_id', (int) $request->query('category'));
        }
        match ($request->query('sort')) {
            'price_low' => $query->orderBy('price'),
            'price_high' => $query->orderByDesc('price'),
            default => $query->latest()->orderByDesc('id'),
        };

        return view('frontend.products', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function product(Request $request)
    {
        if (!$request->query('id')) {
            return redirect()->route('products');
        }

        $product = Product::active()->with('category')->findOrFail((int) $request->query('id'));

        return view('frontend.product', [
            'product' => $product,
            'reviews' => $product->reviews()->where('is_approved', true)->with('user')->latest()->take(10)->get(),
            'related' => Product::active()->where('id', '!=', $product->id)->latest()->take(3)->get(),
        ]);
    }

    public function cart()
    {
        return view('frontend.cart');
    }

    public function privacy()
    {
        return view('frontend.privacy');
    }

    public function terms()
    {
        return view('frontend.terms');
    }

    // ─── Admin (view-only routes, actual data via API) ───────────────────────

    public function adminDashboard()
    {
        return view('admin.dashboard');
    }

    public function adminProducts()
    {
        $products   = Product::with('category')->latest()->get();
        $categories = Category::orderBy('name')->get();
        return view('admin.products', compact('products', 'categories'));
    }

    public function adminOrders()
    {
        $orders = Order::with('user')->latest()->take(50)->get();
        return view('admin.orders', compact('orders'));
    }

    public function adminUsers()
    {
        $users = User::latest()->get();
        return view('admin.users', compact('users'));
    }

    public function adminReviews()
    {
        $reviews = Review::with(['user', 'product'])->latest()->get();
        return view('admin.reviews', compact('reviews'));
    }

    public function adminCategories()
    {
        $categories = Category::withCount('products')->get();
        return view('admin.categories', compact('categories'));
    }

    public function adminCoupons()
    {
        return view('admin.coupons');
    }

    public function adminBanners()
    {
        return view('admin.banners');
    }

    public function adminSubscriptions()
    {
        return view('admin.subscriptions');
    }

    public function adminEmails()
    {
        return view('admin.emails');
    }

    public function adminRegister()
    {
        return view('admin.register');
    }

    public function adminLoginHistory()
    {
        return view('admin.login-history');
    }
}
