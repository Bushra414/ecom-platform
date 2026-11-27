@php
    // Synthesize concise AI-style highlights from real product attributes & catalog metadata
    $aiBullets = [];
    foreach ($product->attributeValues->take(3) as $attributeValue) {
        if ($attributeValue->attribute && trim((string) $attributeValue->display_value) !== '') {
            $aiBullets[] = [
                'label' => $attributeValue->attribute->name,
                'text' => $attributeValue->display_value,
            ];
        }
    }

    if ($bestOffer?->warranty) {
        $warrantyText = $isArabic
            ? ($bestOffer->warranty->terms_ar ?: $bestOffer->warranty->terms_en)
            : ($bestOffer->warranty->terms_en ?: $bestOffer->warranty->terms_ar);
        if ($warrantyText) {
            $aiBullets[] = [
                'label' => $isArabic ? 'الضمان' : 'Warranty',
                'text' => $warrantyText,
            ];
        }
    }

    if (empty($aiBullets) && $product->description) {
        $aiBullets[] = [
            'label' => $isArabic ? 'نظرة عامة' : 'Key Highlight',
            'text' => \Illuminate\Support\Str::limit($product->description, 140),
        ];
    }

    // Build structured General Identity specifications + Category-grouped specifications
    $generalTiles = collect([
        [
            'label' => $isArabic ? 'العلامة التجارية' : 'Brand',
            'value' => $brandName ?: ($isArabic ? 'غير محدد' : 'Standard'),
        ],
        [
            'label' => $isArabic ? 'الموديل' : 'Model Number',
            'value' => $product->model ?: 'N/A',
        ],
        [
            'label' => $isArabic ? 'الفئة' : 'Category',
            'value' => $product->primaryCategory?->name ?? 'N/A',
        ],
    ]);

    if ($bestOffer) {
        $generalTiles->push([
            'label' => $isArabic ? 'الحالة' : 'Condition',
            'value' => ucfirst((string) ($bestOffer->condition->value ?? $bestOffer->condition ?? 'New')),
        ]);
    }

    if (! empty($initialColor['name'])) {
        $generalTiles->push([
            'label' => $isArabic ? 'اللون' : 'Color',
            'value' => $initialColor['name'],
        ]);
    }

    $specSections = collect();
    $generalGroupKey = $isArabic ? 'معلومات عامة' : 'General';

    $dynamicGroups = $groupedSpecs ?? collect();
    if ($dynamicGroups->has($generalGroupKey)) {
        $mergedGeneral = $generalTiles->merge($dynamicGroups->get($generalGroupKey));
        $specSections->put($generalGroupKey, $mergedGeneral);
        foreach ($dynamicGroups as $groupName => $items) {
            if ($groupName !== $generalGroupKey) {
                $specSections->put($groupName, $items);
            }
        }
    } else {
        $specSections->put($generalGroupKey, $generalTiles);
        foreach ($dynamicGroups as $groupName => $items) {
            $specSections->put($groupName, $items);
        }
    }

    $descriptionText = (string) ($product->description ?? '');
    $descriptionSentences = collect(preg_split('/(?<=[.!?])\s+|\r?\n+/', trim($descriptionText)))
        ->filter(fn ($line) => trim($line) !== '')
        ->values();
    $hasLongOverview = strlen($descriptionText) > 220 || $descriptionSentences->count() > 3;
@endphp

<section class="space-y-3.5 pt-2" id="product-overview-section">
    <h2 class="text-lg font-extrabold text-slate-900">
        {{ $isArabic ? 'نظرة عامة على المنتج' : 'Product Overview' }}
    </h2>

    <!-- 1. Summarised by Shaabyati AI -->
    @if(! empty($aiBullets))
        <div class="rounded-2xl bg-[#F8F6FF] border border-[#EDE9FE] p-4 space-y-2.5">
            <div class="flex items-center gap-1.5 text-xs font-extrabold text-[#6D28D9]">
                <span class="material-symbols-outlined text-sm">auto_awesome</span>
                <span>{{ $isArabic ? 'ملخص ذكي من شعبياتي' : 'Summarised by Shaabyati AI' }}</span>
            </div>
            <ul class="space-y-1.5 text-xs text-slate-700 leading-relaxed">
                @foreach($aiBullets as $bullet)
                    <li class="flex items-start gap-2">
                        <span class="text-[#7C3AED] font-bold mt-0.5 shrink-0">✦</span>
                        <span>
                            <strong class="text-slate-900">{{ $bullet['label'] }}:</strong>
                            {{ $bullet['text'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 2. Description & Highlights -->
    @if($descriptionText !== '')
        <div class="rounded-2xl bg-white border border-slate-200 p-4 space-y-3">
            <div class="space-y-1.5">
                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wide">
                    {{ $isArabic ? 'الوصف' : 'Description' }}
                </h3>
                <p id="pdp-description-text"
                   class="text-xs sm:text-[13px] text-slate-600 leading-relaxed {{ $hasLongOverview ? 'line-clamp-3' : '' }}">
                    {{ $descriptionText }}
                </p>
            </div>

            @if($descriptionSentences->count() > 1)
                <div class="space-y-1.5 pt-2 border-t border-slate-100">
                    <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wide">
                        {{ $isArabic ? 'أبرز المميزات' : 'Highlights' }}
                    </h4>
                    <ul id="pdp-highlights-list" class="space-y-1 text-xs text-slate-600 list-disc ps-4">
                        @foreach($descriptionSentences as $index => $sentence)
                            <li class="{{ $index >= 3 ? 'hidden pdp-extra-highlight' : '' }}">{{ $sentence }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($hasLongOverview)
                <button type="button"
                        id="pdp-read-more-desc-btn"
                        class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#1D4ED8] hover:text-[#091426] uppercase tracking-wide cursor-pointer">
                    <span class="material-symbols-outlined text-sm">add</span>
                    <span>{{ $isArabic ? 'اقرأ المزيد' : 'READ MORE' }}</span>
                </button>
            @endif
        </div>
    @endif

    <!-- 3. Specifications (Grouped Logical Sections) -->
    <div class="rounded-2xl bg-white border border-slate-200 p-4 space-y-4">
        <h3 class="text-sm font-extrabold text-slate-900">
            {{ $isArabic ? 'المواصفات الفنية الكاملة' : 'Specifications' }}
        </h3>

        <div class="space-y-4" id="pdp-specs-grid">
            @php $sectionIndex = 0; @endphp
            @foreach($specSections as $groupTitle => $items)
                <div class="space-y-2 {{ $sectionIndex >= 2 ? 'hidden pdp-extra-spec' : '' }}">
                    <h4 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-1">
                        {{ $groupTitle }}
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($items as $tile)
                            <div class="rounded-xl bg-[#F7F8FA] border border-slate-100 px-3 py-2">
                                <span class="block text-[10px] font-semibold text-slate-500 uppercase tracking-wider">
                                    {{ $tile['label'] }}
                                </span>
                                <span class="block text-xs font-bold text-slate-900 mt-0.5 break-words">
                                    {{ $tile['value'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @php $sectionIndex++; @endphp
            @endforeach
        </div>

        @if($specSections->count() > 2)
            <button type="button"
                    id="pdp-read-more-specs-btn"
                    class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#1D4ED8] hover:text-[#091426] uppercase tracking-wide cursor-pointer">
                <span class="material-symbols-outlined text-sm">add</span>
                <span>{{ $isArabic ? 'عرض كل المواصفات' : 'READ MORE' }}</span>
            </button>
        @endif
    </div>
</section>
