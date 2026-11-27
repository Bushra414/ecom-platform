<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectMarketRequestForm;
use App\Http\Requests\Admin\StoreMarketRequest;
use App\Http\Requests\Admin\UpdateMarketRequest;
use App\Modules\Catalog\Models\Category;
use App\Modules\Stores\Actions\CreateMarketFromRequest;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\MarketAdditionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MarketDistrictController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = Market::query()
            ->with(['city', 'categories'])
            ->withCount('stores');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('city', function ($cq) use ($search) {
                        $cq->where('name_ar', 'like', "%{$search}%")
                            ->orWhere('name_en', 'like', "%{$search}%");
                    });
            });
        }

        $markets = $query->latest()->paginate(15)->withQueryString();
        $pendingRequestsCount = MarketAdditionRequest::where('status', 'pending')->count();

        return view('admin.markets.index', compact('markets', 'status', 'search', 'pendingRequestsCount'));
    }

    public function create(): View
    {
        $cities = City::orderBy('name_ar')->get();
        $categories = Category::whereNull('parent_id')->orderBy('name_ar')->get();

        return view('admin.markets.create', compact('cities', 'categories'));
    }

    public function store(StoreMarketRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('banner_image')) {
            $data['banner_image_key'] = $request->file('banner_image')->store('markets/banners', 'public');
        }

        if (empty($data['slug'])) {
            $baseSlug = Str::slug($data['name_en'] ?? $data['name_ar']);
            $data['slug'] = $baseSlug ?: 'market-'.Str::lower(Str::random(6));
        }

        if (! empty($data['boundary_coordinates']) && is_string($data['boundary_coordinates'])) {
            $decoded = json_decode($data['boundary_coordinates'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $data['boundary_coordinates'] = $decoded;
            }
        }

        $categoryIds = $data['category_ids'] ?? [];
        unset($data['category_ids'], $data['banner_image']);

        $market = Market::create($data);

        if (! empty($categoryIds)) {
            $market->categories()->sync($categoryIds);
        }

        return localized_redirect('admin.markets.show', $market)
            ->with('success', app()->getLocale() === 'ar' ? 'تم إنشاء الحي التجاري بنجاح.' : 'Commercial district created successfully.');
    }

    public function show(Market $market): View
    {
        $market->load([
            'city.governorate',
            'categories',
            'stores' => function ($q) {
                $q->with('location')->latest();
            },
        ]);

        return view('admin.markets.show', compact('market'));
    }

    public function edit(Market $market): View
    {
        $market->load(['categories']);
        $cities = City::orderBy('name_ar')->get();
        $categories = Category::whereNull('parent_id')->orderBy('name_ar')->get();

        return view('admin.markets.edit', compact('market', 'cities', 'categories'));
    }

    public function update(UpdateMarketRequest $request, Market $market): RedirectResponse
    {
        $data = $request->validated();

        if ($request->boolean('remove_banner_image') && ! $request->hasFile('banner_image')) {
            if ($market->banner_image_key && Storage::disk('public')->exists($market->banner_image_key)) {
                Storage::disk('public')->delete($market->banner_image_key);
            }
            $data['banner_image_key'] = null;
        }

        if ($request->hasFile('banner_image')) {
            if ($market->banner_image_key && Storage::disk('public')->exists($market->banner_image_key)) {
                Storage::disk('public')->delete($market->banner_image_key);
            }
            $data['banner_image_key'] = $request->file('banner_image')->store('markets/banners', 'public');
        }

        if (! empty($data['boundary_coordinates']) && is_string($data['boundary_coordinates'])) {
            $decoded = json_decode($data['boundary_coordinates'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $data['boundary_coordinates'] = $decoded;
            }
        }

        $categoryIds = $data['category_ids'] ?? [];
        unset($data['category_ids'], $data['banner_image'], $data['remove_banner_image']);

        $market->update($data);
        $market->categories()->sync($categoryIds);

        return localized_redirect('admin.markets.show', $market)
            ->with('success', app()->getLocale() === 'ar' ? 'تم تحديث بيانات الحي التجاري بنجاح.' : 'Commercial district updated successfully.');
    }

    public function destroy(Market $market): RedirectResponse
    {
        if ($market->stores()->exists()) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'لا يمكن حذف الحي التجاري لاحتوائه على متاجر مرتبطة. يرجى نقل المتاجر أولاً.'
                : 'Cannot delete commercial district with associated stores. Reassign stores first.');
        }

        $market->categories()->detach();
        $market->delete();

        return localized_redirect('admin.markets.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم حذف الحي التجاري بنجاح.' : 'Commercial district deleted successfully.');
    }

    public function toggleStatus(Market $market): RedirectResponse
    {
        $market->status = $market->status === 'active' ? 'inactive' : 'active';
        $market->save();

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تغيير حالة السوق التجاري بنجاح.'
            : 'District status toggled successfully.');
    }

    public function requestsIndex(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $query = MarketAdditionRequest::query()->with('user');

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $requests = $query->latest()->paginate(15)->withQueryString();

        return view('admin.markets.requests.index', compact('requests', 'status'));
    }

    public function requestsShow(MarketAdditionRequest $request): View
    {
        $request->load('user');
        $cities = City::orderBy('name_ar')->get();
        $categories = Category::whereNull('parent_id')->orderBy('name_ar')->get();

        return view('admin.markets.requests.show', [
            'marketRequest' => $request,
            'cities' => $cities,
            'categories' => $categories,
        ]);
    }

    public function requestsApprove(Request $request, MarketAdditionRequest $marketAdditionRequest, CreateMarketFromRequest $action): RedirectResponse
    {
        $overrides = $request->validate([
            'name_ar' => ['nullable', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'string', 'in:active,inactive,coming_soon'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'opening_hours_note' => ['nullable', 'string', 'max:255'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $market = $action->execute($marketAdditionRequest, $overrides);

        return localized_redirect('admin.markets.show', $market)
            ->with('success', app()->getLocale() === 'ar' ? 'تمت الموافقة على الطلب وإنشاء السوق التجاري بنجاح.' : 'Request approved and commercial district created.');
    }

    public function requestsReject(RejectMarketRequestForm $request, MarketAdditionRequest $marketAdditionRequest): RedirectResponse
    {
        $marketAdditionRequest->update([
            'status' => 'rejected',
            'notes' => $request->input('rejection_reason') ?: $marketAdditionRequest->notes,
        ]);

        return localized_redirect('admin.markets.requests.index')
            ->with('success', app()->getLocale() === 'ar' ? 'تم رفض طلب إضافة السوق.' : 'Request rejected.');
    }
}
