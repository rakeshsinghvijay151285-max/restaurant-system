<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Restaurant Controller (API)
 *
 * Public list and show; create/update/delete protected by RestaurantPolicy.
 * Image uploads use ImageUploadService (S3 or local).
 */
class RestaurantController extends Controller
{
    public function __construct(protected ImageUploadService $imageUpload) {}

    /**
     * List active restaurants (and all for admin).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Restaurant::withCount(['restaurantTables', 'menuCategories']);
        $user = $request->user();
        if (! $user || (! $user->isSuperAdmin() && ! $user->restaurantStaff()->exists())) {
            $query->where('is_active', true);
        }
        if ($request->has('city')) {
            $query->where('city', 'like', '%'.$request->city.'%');
        }
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('description', 'like', '%'.$request->search.'%');
            });
        }
        $restaurants = $query->latest()->paginate($request->get('per_page', 15));
        return response()->json($restaurants);
    }

    /**
     * Show single restaurant with tables and menu categories + items.
     * Guests can view only active restaurants; logged-in users follow policy.
     */
    public function show(Request $request, Restaurant $restaurant): JsonResponse
    {
        if ($request->user()) {
            $this->authorize('view', $restaurant);
        } elseif (! $restaurant->is_active) {
            abort(403, 'Restaurant is not available.');
        }
        $restaurant->load(['restaurantTables', 'menuCategories.menuItems']);
        $restaurant->append(['logo_url', 'cover_image_url']); // optional accessors
        return response()->json($restaurant);
    }

    /**
     * Create restaurant (super admin only).
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Restaurant::class);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:restaurants,slug'],
            'description' => ['nullable', 'string'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'size:2'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email'],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'cover_image' => ['nullable', 'image', 'max:2048'],
        ]);
        $logo = $request->file('logo');
        $cover = $request->file('cover_image');
        unset($validated['logo'], $validated['cover_image']);
        $restaurant = Restaurant::create($validated);
        if ($logo) {
            $restaurant->update(['logo' => $this->imageUpload->upload($logo, 'restaurants')]);
        }
        if ($cover) {
            $restaurant->update(['cover_image' => $this->imageUpload->upload($cover, 'restaurants')]);
        }
        return response()->json(['message' => 'Restaurant created.', 'restaurant' => $restaurant], 201);
    }

    /**
     * Update restaurant.
     */
    public function update(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', 'unique:restaurants,slug,'.$restaurant->id],
            'description' => ['nullable', 'string'],
            'address' => ['sometimes', 'string'],
            'city' => ['sometimes', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'size:2'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'phone' => ['sometimes', 'string', 'max:20'],
            'email' => ['sometimes', 'email'],
            'opening_time' => ['sometimes', 'date_format:H:i'],
            'closing_time' => ['sometimes', 'date_format:H:i'],
            'is_active' => ['sometimes', 'boolean'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'cover_image' => ['nullable', 'image', 'max:2048'],
        ]);
        $logo = $request->file('logo');
        $cover = $request->file('cover_image');
        unset($validated['logo'], $validated['cover_image']);
        $restaurant->fill($validated);
        if ($logo) {
            $restaurant->logo = $this->imageUpload->upload($logo, 'restaurants', $restaurant->logo);
        }
        if ($cover) {
            $restaurant->cover_image = $this->imageUpload->upload($cover, 'restaurants', $restaurant->cover_image);
        }
        $restaurant->save();
        return response()->json(['message' => 'Restaurant updated.', 'restaurant' => $restaurant]);
    }

    /**
     * Delete restaurant (super admin only).
     */
    public function destroy(Restaurant $restaurant): JsonResponse
    {
        $this->authorize('delete', $restaurant);
        $restaurant->delete();
        return response()->json(['message' => 'Restaurant deleted.']);
    }
}
