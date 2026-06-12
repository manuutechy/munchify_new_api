<?php

namespace App\Modules\Catalogue\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalogue\Models\Campus;
use App\Modules\Catalogue\Models\Product;
use App\Modules\Modules\Models\Module;
use App\Modules\Vendors\Models\Vendor;
use App\Shared\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscoveryController extends Controller
{
    public function modules(): JsonResponse
    {
        $modules = Module::where('is_active', true)->orderBy('sort_order', 'asc')->get();
        return ApiResponse::success($modules, 'Modules retrieved successfully.');
    }

    public function campuses(): JsonResponse
    {
        $campuses = Campus::where('is_active', true)->get();
        return ApiResponse::success($campuses, 'Campuses retrieved successfully.');
    }

    public function feed(Request $request): JsonResponse
    {
        $campusId = $request->query('campus_id');

        $query = Vendor::where('status', 'active');
        if ($campusId) {
            $query->where('campus_id', $campusId);
        }

        $trendingVendors = $query->orderBy('rating', 'desc')->take(5)->get();
        $featuredProducts = Product::where('is_featured', true)->where('is_available', true)->take(10)->get();

        return ApiResponse::success([
            'trending_vendors' => $trendingVendors,
            'featured_products' => $featuredProducts,
        ], 'Home feed retrieved successfully.');
    }

    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q', '');
        $moduleId = $request->query('module_id');
        $campusId = $request->query('campus_id');

        // Fallback standard database search if Typesense/Scout is offline or mock
        $vendorQuery = Vendor::where('status', 'active')
            ->where('name', 'like', "%{$q}%");

        if ($moduleId) {
            $vendorQuery->where('module_id', $moduleId);
        }
        if ($campusId) {
            $vendorQuery->where('campus_id', $campusId);
        }

        $vendors = $vendorQuery->take(10)->get();

        $productQuery = Product::where('is_available', true)
            ->where('name', 'like', "%{$q}%");
        $products = $productQuery->take(15)->get();

        return ApiResponse::success([
            'vendors' => $vendors,
            'products' => $products,
        ], 'Search results retrieved successfully.');
    }

    public function vendors(Request $request): JsonResponse
    {
        $request->validate([
            'campus_id' => 'required|string',
            'module_id' => 'nullable|string',
        ]);

        $query = Vendor::where('campus_id', $request->campus_id)
            ->where('status', 'active');

        if ($request->module_id) {
            $query->where('module_id', $request->module_id);
        }

        $vendors = $query->orderBy('is_featured', 'desc')->orderBy('rating', 'desc')->get();

        return ApiResponse::success($vendors, 'Vendors retrieved successfully.');
    }

    public function vendorStorefront(string $slug): JsonResponse
    {
        $vendor = Vendor::where('slug', $slug)
            ->with(['categories.products' => function ($query) {
                $query->where('is_available', true)->orderBy('sort_order', 'asc');
            }, 'hours'])
            ->first();

        if (!$vendor) {
            return ApiResponse::error('Vendor storefront not found.', [], 404);
        }

        return ApiResponse::success($vendor, 'Vendor storefront retrieved successfully.');
    }

    public function vendorProducts(string $slug): JsonResponse
    {
        $vendor = Vendor::where('slug', $slug)->first();

        if (!$vendor) {
            return ApiResponse::error('Vendor not found.', [], 404);
        }

        $products = Product::where('vendor_id', $vendor->id)
            ->where('is_available', true)
            ->get();

        return ApiResponse::success($products, 'Vendor products retrieved successfully.');
    }

    public function vendorReviews(Request $request, string $id): JsonResponse
    {
        $vendor = Vendor::find($id);

        if (!$vendor) {
            return ApiResponse::error('Vendor not found.', [], 404);
        }

        // We will paginate vendor reviews. Since we have orders/reviews table, let's read it.
        $reviews = \App\Modules\Orders\Models\Review::where('vendor_id', $id)
            ->with('reviewer')
            ->orderBy('created_at', 'desc')
            ->paginate($request->query('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $reviews->items(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
            ]
        ]);
    }
}
