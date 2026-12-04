@php
    $isAr = app()->getLocale() === 'ar';
    $lp = $isAr ? 'ar.' : '';

    $dbFashionCategories = \Illuminate\Support\Facades\Schema::hasTable('categories')
        ? \App\Modules\Catalog\Models\Category::query()
            ->whereIn('slug', ['mens-clothing', 'womens-clothing', 'kids-clothing'])
            ->pluck('image_key', 'slug')
        : collect();

    $departments = [
        [
            'slug' => 'mens-clothing',
            'en' => "Men's Clothing",
            'ar' => 'ملابس وأزياء رجالية',
            'tag_en' => 'Tailored & Casual',
            'tag_ar' => 'كلاسيك وكاجوال',
            'img' => \App\Services\ProductImageResolver::resolve($dbFashionCategories->get('mens-clothing') ?: 'categories/mens-clothing.jpg'),
        ],
        [
            'slug' => 'womens-clothing',
            'en' => "Women's Clothing",
            'ar' => 'ملابس وأزياء نسائية',
            'tag_en' => 'Atelier & Modest',
            'tag_ar' => 'أزياء عصرية ومحتشمة',
            'img' => \App\Services\ProductImageResolver::resolve($dbFashionCategories->get('womens-clothing') ?: 'categories/womens-clothing.jpg'),
        ],
        [
            'slug' => 'kids-clothing',
            'en' => 'Kids Clothing',
            'ar' => 'ملابس الأطفال',
            'tag_en' => 'Baby, Toddlers & Juniors',
            'tag_ar' => 'رضّع وأطفال وناشئين',
            'img' => \App\Services\ProductImageResolver::resolve($dbFashionCategories->get('kids-clothing') ?: 'categories/kids-clothing.jpg'),
        ],
    ];
@endphp

<!-- Fashion & Apparel 3-Way Department Gateway -->
<section class="my-space-lg">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg sm:text-2xl font-extrabold text-slate-900">
            {{ __('Choose Your Fashion Department') }}
        </h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach ($departments as $dept)
            @php
                $title = $isAr ? $dept['ar'] : $dept['en'];
                $tag = $isAr ? $dept['tag_ar'] : $dept['tag_en'];
            @endphp
            <a href="{{ route($lp.'categories.show', ['category' => $dept['slug']]) }}"
               class="group relative rounded-2xl overflow-hidden aspect-[4/3] border border-slate-200 shadow-sm">
                <img src="{{ $dept['img'] }}" alt="{{ $title }}" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-transparent flex flex-col justify-end p-5 text-white">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-secondary-container">{{ $tag }}</span>
                    <h3 class="text-xl font-extrabold mt-0.5">{{ $title }}</h3>
                </div>
            </a>
        @endforeach
    </div>
</section>
