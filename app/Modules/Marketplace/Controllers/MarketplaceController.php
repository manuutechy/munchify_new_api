<?php

namespace App\Modules\Marketplace\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Models\Listing;
use App\Modules\Marketplace\Models\ListingOffer;
use App\Shared\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MarketplaceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Listing::where('status', 'active');

        if ($request->query('campus_id')) {
            $query->where('campus_id', $request->campus_id);
        }

        if ($request->query('module_id')) {
            $query->where('module_id', $request->module_id);
        }

        $listings = $query->orderBy('created_at', 'desc')->paginate($request->query('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $listings->items(),
            'meta' => [
                'current_page' => $listings->currentPage(),
                'last_page' => $listings->lastPage(),
                'per_page' => $listings->perPage(),
                'total' => $listings->total(),
            ]
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $listing = Listing::with(['seller', 'campus'])->find($id);

        if (!$listing) {
            return ApiResponse::error('Marketplace listing not found.', [], 404);
        }

        $listing->increment('views_count');

        return ApiResponse::success($listing, 'Marketplace listing retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'is_negotiable' => 'nullable|boolean',
            'condition' => 'required|in:new,like_new,good,fair',
            'module_id' => 'required|uuid|exists:modules,id',
            'campus_id' => 'required|uuid|exists:campuses,id',
            'images' => 'nullable|array',
            'contact_whatsapp' => 'nullable|boolean',
        ]);

        $listing = Listing::create([
            'seller_id' => $request->user()->id,
            'module_id' => $request->module_id,
            'campus_id' => $request->campus_id,
            'title' => $request->title,
            'description' => $request->description,
            'price' => $request->price,
            'is_negotiable' => $request->is_negotiable ?? false,
            'condition' => $request->condition,
            'images' => $request->images,
            'status' => 'active',
            'contact_whatsapp' => $request->contact_whatsapp ?? true,
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        return ApiResponse::success($listing, 'Listing created successfully.', 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $listing = Listing::where('id', $id)->where('seller_id', $request->user()->id)->first();

        if (!$listing) {
            return ApiResponse::error('Listing not found or unauthorized.', [], 404);
        }

        $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'is_negotiable' => 'nullable|boolean',
            'condition' => 'nullable|in:new,like_new,good,fair',
            'status' => 'nullable|in:active,sold,expired,flagged',
        ]);

        $listing->update($request->only([
            'title', 'description', 'price', 'is_negotiable', 'condition', 'status'
        ]));

        return ApiResponse::success($listing, 'Listing updated successfully.');
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $listing = Listing::where('id', $id)->where('seller_id', $request->user()->id)->first();

        if (!$listing) {
            return ApiResponse::error('Listing not found or unauthorized.', [], 404);
        }

        $listing->delete();

        return ApiResponse::success(null, 'Listing deleted successfully.');
    }

    public function makeOffer(Request $request, string $id): JsonResponse
    {
        $listing = Listing::findOrFail($id);

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'message' => 'nullable|string',
        ]);

        $offer = ListingOffer::create([
            'listing_id' => $listing->id,
            'buyer_id' => $request->user()->id,
            'amount' => $request->amount,
            'message' => $request->message,
            'status' => 'pending',
        ]);

        return ApiResponse::success($offer, 'Offer submitted successfully.', 201);
    }

    public function offers(Request $request, string $id): JsonResponse
    {
        $listing = Listing::where('id', $id)->where('seller_id', $request->user()->id)->first();

        if (!$listing) {
            return ApiResponse::error('Listing not found or unauthorized.', [], 404);
        }

        $offers = $listing->offers()->with('buyer')->get();

        return ApiResponse::success($offers, 'Offers retrieved successfully.');
    }

    public function respondToOffer(Request $request, string $offerId): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:accepted,rejected',
        ]);

        $offer = ListingOffer::findOrFail($offerId);

        if ($offer->listing->seller_id !== $request->user()->id) {
            return ApiResponse::error('Unauthorized.', [], 403);
        }

        $offer->update(['status' => $request->status]);

        // If offer is accepted, we mark listing as sold
        if ($request->status === 'accepted') {
            $offer->listing->update(['status' => 'sold']);
        }

        return ApiResponse::success($offer, "Offer status updated to {$request->status}.");
    }
}
