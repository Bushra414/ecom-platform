@extends('admin.layouts.app')

@section('title', 'Customer Delivery Pricing & Subsidy Simulator')

@section('content')
@php($lp = app()->getLocale() === 'ar' ? 'ar.' : '')
<div class="space-y-6">
    <div>
        <a href="{{ route($lp.'admin.delivery.overview') }}" class="text-xs text-[#E89725] hover:underline">← Back to Delivery Operations</a>
        <h1 class="text-2xl font-bold text-white mt-1">Customer Delivery Pricing & Subsidy Simulator (11 EGP/km)</h1>
        <p class="text-xs text-[#8B9EB7]">Uses straight-line Haversine distance approximation across participating store locations. Driver-to-merchant dispatch distance is excluded.</p>
    </div>

    <form method="POST" action="{{ route($lp.'admin.delivery.customer-simulator') }}" class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
        @csrf
        <input type="hidden" name="simulate" value="1">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <div>
                <label class="block text-[#8B9EB7] mb-1">Input Mode</label>
                <select name="input_mode" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white">
                    <option value="distance" @selected(($inputMode ?? 'distance') === 'distance')>Direct Distance (km)</option>
                    <option value="coordinates" @selected(($inputMode ?? 'distance') === 'coordinates')>GPS Coordinates (Haversine)</option>
                </select>
            </div>
            <div><label class="block text-[#8B9EB7] mb-1">Distance (km)</label><input type="number" step="0.1" min="0" name="delivery_distance_km" value="{{ $deliveryDistanceKm ?? 10 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Merchandise Subtotal (EGP)</label><input type="number" step="0.01" min="0" name="merchandise_subtotal" value="{{ $merchandiseSubtotal }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Total Weight (kg)</label><input type="number" step="0.1" min="0" name="total_weight_kg" value="{{ $totalWeightKg }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Stores Count</label><input type="number" min="1" max="5" name="stores_count" value="{{ $storesCount }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white"></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div><label class="block text-[#8B9EB7] mb-1">Customer Lat (GPS mode)</label><input type="number" step="0.000001" name="customer_lat" value="{{ $customerLat }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Customer Lng (GPS mode)</label><input type="number" step="0.000001" name="customer_lng" value="{{ $customerLng }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Store #1 Lat (GPS mode)</label><input type="number" step="0.000001" name="pickups[0][lat]" value="{{ $rawPickups[0]['lat'] ?? 30.0444 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white"></div>
            <div><label class="block text-[#8B9EB7] mb-1">Store #1 Lng (GPS mode)</label><input type="number" step="0.000001" name="pickups[0][lng]" value="{{ $rawPickups[0]['lng'] ?? 31.2357 }}" class="w-full py-2 px-3 rounded-lg bg-[#0a1424] border border-[#1e3557] text-white"></div>
        </div>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#E89725] text-[#0E1B2E] font-bold">Simulate Pricing Breakdown</button>
    </form>

    @if($result)
        <div class="p-6 rounded-2xl bg-[#132238] border border-[#1e3557] space-y-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-white">Simulation Breakdown ({{ $result['distance_source'] }})</h2>
                <span class="px-2.5 py-1 rounded-lg bg-[#0a1424] border border-[#1e3557] text-[#8B9EB7]">Rate: {{ number_format($result['delivery_rate_per_km'], 2) }} EGP/km · Max Weight: {{ number_format($result['max_weight_kg'], 2) }} kg</span>
            </div>

            @if(!empty($result['errors']))
                <div class="p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300">{{ implode(' ', $result['errors']) }}</div>
            @endif

            @if(!empty($result['missing_tier']))
                <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300">No active subsidy tier matched this merchandise subtotal; 0% subsidy applied.</div>
            @endif

            @if(!empty($result['config_warnings']))
                <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 space-y-1">
                    @foreach($result['config_warnings'] as $warning)
                        <span class="block">• {{ $warning }}</span>
                    @endforeach
                </div>
            @endif

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="p-3 rounded-lg bg-[#0a1424]"><span class="text-[#8B9EB7] block">Merchandise Subtotal</span><span class="text-white font-mono font-bold">{{ number_format($result['merchandise_subtotal'], 2) }} EGP</span></div>
                <div class="p-3 rounded-lg bg-[#0a1424]"><span class="text-[#8B9EB7] block">Delivery Distance</span><span class="text-white font-mono font-bold">{{ $result['delivery_distance_km'] }} km</span></div>
                <div class="p-3 rounded-lg bg-[#0a1424]"><span class="text-[#8B9EB7] block">Gross Delivery Cost (L × R)</span><span class="text-white font-mono font-bold">{{ number_format($result['gross_delivery_cost'], 2) }} EGP</span></div>
                <div class="p-3 rounded-lg bg-[#0a1424]">
                    <span class="text-[#8B9EB7] block">Applied Subsidy Tier</span>
                    <span class="text-white font-bold">{{ $result['subsidy_tier']['name_en'] ?? 'None' }} ({{ number_format($result['subsidy_percentage'], 2) }}%)</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424]"><span class="text-[#8B9EB7] block">Raw % Subsidy</span><span class="text-[#8B9EB7] font-mono font-bold">{{ number_format($result['raw_percentage_subsidy'] ?? 0, 2) }} EGP</span></div>
                <div class="p-3 rounded-lg bg-[#0a1424]">
                    <span class="text-[#8B9EB7] block">Shaabyati Subsidy @if(!empty($result['cap_applied']))<span class="text-amber-300">(Capped at {{ number_format($result['subsidy_cap'], 2) }})</span>@endif</span>
                    <span class="text-amber-300 font-mono font-bold">{{ number_format($result['subsidy_amount'], 2) }} EGP</span>
                </div>
                <div class="p-3 rounded-lg bg-[#0a1424]"><span class="text-[#8B9EB7] block">Customer Delivery Contribution</span><span class="text-emerald-400 font-mono font-bold">{{ number_format($result['customer_delivery_contribution'], 2) }} EGP</span></div>
                <div class="p-3 rounded-lg bg-[#0a1424]"><span class="text-[#8B9EB7] block">Total Payable</span><span class="text-[#E89725] font-mono font-bold">{{ number_format($result['total_payable'], 2) }} EGP</span></div>
            </div>
        </div>
    @endif
</div>
@endsection
