/**
 * Shaabyati Product Color Engine
 * Real-time resolution & procedural color generation from typed names (Bilingual Arabic/English).
 */
(function (window) {
    'use strict';

    // Normalize Arabic text (strip tashkeel, normalize alef, taa marbuta, etc.)
    function normalizeText(str) {
        if (!str) return '';
        return str
            .toLowerCase()
            .trim()
            .replace(/[\u064B-\u065F\u0670]/g, '') // remove diacritics
            .replace(/[أإآ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي')
            .replace(/\s+/g, ' ');
    }

    // Helper: Convert HSL to Hex
    function hslToHex(h, s, l) {
        l /= 100;
        const a = (s * Math.min(l, 1 - l)) / 100;
        const f = n => {
            const k = (n + h / 30) % 12;
            const color = l - a * Math.max(Math.min(k - 3, 9 - k, 1), -1);
            return Math.round(255 * color).toString(16).padStart(2, '0');
        };
        return `#${f(0)}${f(8)}${f(4)}`.toUpperCase();
    }

    // Helper: Convert Hex to HSL
    function hexToHsl(hex) {
        hex = hex.replace(/^#/, '');
        if (hex.length === 3) {
            hex = hex.split('').map(c => c + c).join('');
        }
        const num = parseInt(hex, 16);
        const r = ((num >> 16) & 255) / 255;
        const g = ((num >> 8) & 255) / 255;
        const b = (num & 255) / 255;

        const max = Math.max(r, g, b), min = Math.min(r, g, b);
        let h, s, l = (max + min) / 2;

        if (max === min) {
            h = s = 0;
        } else {
            const d = max - min;
            s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
            switch (max) {
                case r: h = ((g - b) / d + (g < b ? 6 : 0)) * 60; break;
                case g: h = ((b - r) / d + 2) * 60; break;
                case b: h = ((r - g) / d + 4) * 60; break;
            }
        }
        return { h: Math.round(h), s: Math.round(s * 100), l: Math.round(l * 100) };
    }

    // High-fidelity Retail & Arabic/English Color Dictionary
    const DICTIONARY = {
        // Pinks & Roses
        'pink': '#F472B6',
        'وردي': '#F472B6',
        'زهري': '#F472B6',
        'بينك': '#F472B6',
        'soft pink': '#F9A8D4',
        'وردي ناعم': '#F9A8D4',
        'بيبي بينك': '#F9A8D4',
        'baby pink': '#F4C2C2',
        'hot pink': '#EC4899',
        'وردي فاقع': '#EC4899',
        'rose gold': '#B76E79',
        'وردي ذهبي': '#B76E79',
        'روز جولد': '#B76E79',
        'fuchsia': '#FF00FF',
        'فوشيا': '#FF00FF',
        'magenta': '#FF0090',
        'ماجنتا': '#FF0090',

        // Blues & Cyans
        'blue': '#2563EB',
        'ازرق': '#2563EB',
        'بلو': '#2563EB',
        'navy': '#0F172A',
        'navy blue': '#0F172A',
        'كحلي': '#0F172A',
        'ازرق كحلي': '#0F172A',
        'ازرق داكن': '#0F172A',
        'ازرق ليلي': '#0F172A',
        'ice blue': '#A0C4E2',
        'سماوي ثلجي': '#A0C4E2',
        'ازرق ثلجي': '#A0C4E2',
        'ثلجي': '#A0C4E2',
        'sky blue': '#38BDF8',
        'سماوي': '#38BDF8',
        'ازرق سماوي': '#38BDF8',
        'baby blue': '#89CFF0',
        'بيبي بلو': '#89CFF0',
        'midnight': '#191970',
        'midnight blue': '#191970',
        'royal blue': '#4169E1',
        'ازرق ملكي': '#4169E1',
        'teal': '#008080',
        'تيل': '#008080',
        'turquoise': '#06B6D4',
        'تركواز': '#06B6D4',
        'فيروزي': '#06B6D4',
        'cyan': '#06B6D4',
        'سيدات': '#06B6D4',
        'petrol': '#0E4D64',
        'بترولي': '#0E4D64',
        'ازرق بترولي': '#0E4D64',

        // Greens
        'green': '#10B981',
        'اخضر': '#10B981',
        'جرين': '#10B981',
        'emerald': '#059669',
        'emerald green': '#059669',
        'زمردي': '#059669',
        'اخضر زمردي': '#059669',
        'olive': '#556B2F',
        'زيتي': '#556B2F',
        'زيتوني': '#556B2F',
        'mint': '#6EE7B7',
        'mint green': '#6EE7B7',
        'نعناعي': '#6EE7B7',
        'مينت': '#6EE7B7',
        'sage': '#9DC183',
        'ميرميه': '#9DC183',
        'pistachio': '#93C572',
        'فستقي': '#93C572',
        'lime': '#84CC16',
        'ليموني اخضر': '#84CC16',
        'forest green': '#228B22',
        'اخضر غابي': '#228B22',
        'neon green': '#22C55E',
        'اخضر فسفوري': '#22C55E',

        // Reds & Purples
        'red': '#EF4444',
        'احمر': '#EF4444',
        'ريد': '#EF4444',
        'crimson': '#DC2626',
        'قرمزي': '#DC2626',
        'burgundy': '#800020',
        'نبيتي': '#800020',
        'عنابي': '#800020',
        'دم الغزال': '#800020',
        'بورجندي': '#800020',
        'maroon': '#800000',
        'مارون': '#800000',
        'wine': '#722F37',
        'ruby': '#E0115F',
        'ياقوتي': '#E0115F',
        'purple': '#8B5CF6',
        'بنفسجي': '#8B5CF6',
        'موف': '#8B5CF6',
        'بيربل': '#8B5CF6',
        'lavender': '#A855F7',
        'لافندر': '#A855F7',
        'خزامي': '#A855F7',
        'violet': '#7C3AED',
        'فايلوت': '#7C3AED',
        'ارجواني': '#7C3AED',
        'plum': '#DDA0DD',
        'برقوقي': '#DDA0DD',
        'lilac': '#C8A2C8',
        'ليلكي': '#C8A2C8',
        'indigo': '#4338CA',
        'نيلي': '#4338CA',

        // Yellows & Oranges
        'yellow': '#FACC15',
        'اصفر': '#FACC15',
        'يلو': '#FACC15',
        'lemon': '#FDE047',
        'lemon yellow': '#FDE047',
        'ليموني': '#FDE047',
        'mustard': '#D97706',
        'خردلي': '#D97706',
        'gold': '#E89725',
        'classic gold': '#E89725',
        'ذهبي': '#E89725',
        'جولد': '#E89725',
        'orange': '#F97316',
        'برتقالي': '#F97316',
        'اورانج': '#F97316',
        'peach': '#FB923C',
        'خوخي': '#FB923C',
        'apricot': '#FB923C',
        'مشمشي': '#FB923C',
        'coral': '#FF6F61',
        'مرجاني': '#FF6F61',
        'كورال': '#FF6F61',
        'amber': '#F59E0B',
        'كهرماني': '#F59E0B',
        'tangerine': '#F97316',
        'يوسفي': '#F97316',

        // Neutrals & Tech Hardware Shades
        'black': '#0F172A',
        'اسود': '#0F172A',
        'بلاك': '#0F172A',
        'phantom black': '#1E293B',
        'اسود فانتوم': '#1E293B',
        'فانتوم بلاك': '#1E293B',
        'charcoal': '#36454F',
        'فحمي': '#36454F',
        'jet black': '#0A0A0A',
        'اسود حالك': '#0A0A0A',
        'white': '#FFFFFF',
        'ابيض': '#FFFFFF',
        'وايت': '#FFFFFF',
        'pearl white': '#F8FAFC',
        'لؤلؤي': '#F8FAFC',
        'ابيض لؤلؤي': '#F8FAFC',
        'off white': '#FAF9F6',
        'اوف وايت': '#FAF9F6',
        'ivory': '#FFFFF0',
        'عاجي': '#FFFFF0',
        'cream': '#FFFDD0',
        'كريمي': '#FFFDD0',
        'gray': '#64748B',
        'grey': '#64748B',
        'رمادي': '#64748B',
        'رصاصي': '#64748B',
        'space gray': '#475569',
        'رمادي داكن': '#475569',
        'سبيس جري': '#475569',
        'رمادي فلكي': '#475569',
        'silver': '#CBD5E1',
        'فضي': '#CBD5E1',
        'سيلفر': '#CBD5E1',
        'titanium': '#94A3B8',
        'تيتانيوم': '#94A3B8',
        'titanium silver': '#CBD5E1',
        'فضي تيتانيوم': '#CBD5E1',
        'natural titanium': '#9E9885',
        'تيتانيوم طبيعي': '#9E9885',
        'desert titanium': '#C5B49E',
        'تيتانيوم صحراوي': '#C5B49E',
        'black titanium': '#2C2B29',
        'تيتانيوم اسود': '#2C2B29',
        'white titanium': '#F2F1ED',
        'تيتانيوم ابيض': '#F2F1ED',
        'starlight': '#F8F9FA',
        'ستارلايت': '#F8F9FA',
        'graphite': '#41424C',
        'جرافيت': '#41424C',
        'gunmetal': '#2A3439',
        'جن ميتال': '#2A3439',
        'bronze': '#CD7F32',
        'برونزي': '#CD7F32',
        'copper': '#B87333',
        'نحاسي': '#B87333',

        // Browns & Earthy
        'brown': '#78350F',
        'بني': '#78350F',
        'براون': '#78350F',
        'chocolate': '#451A03',
        'شوكولاته': '#451A03',
        'بني داكن': '#451A03',
        'coffee': '#6F4E37',
        'قهوه': '#6F4E37',
        'كافيه': '#6F4E37',
        'mocha': '#3B2F2F',
        'موكا': '#3B2F2F',
        'caramel': '#B45309',
        'كراميل': '#B45309',
        'honey': '#D97706',
        'عسلي': '#D97706',
        'beige': '#D2B48C',
        'بيج': '#D2B48C',
        'camel': '#C19A6B',
        'جملي': '#C19A6B',
        'sand': '#C2B280',
        'رملي': '#C2B280',
        'khaki': '#C3B091',
        'كاكي': '#C3B091',
        'taupe': '#483C32',
        'terracotta': '#E2725B',
        'طوبي': '#E2725B',
        'rust': '#B7410E',
        'صداي': '#B7410E',
    };

    // Standard CSS color validator/parser using offscreen DOM element
    function parseCssColor(name) {
        if (!name || typeof name !== 'string') return null;
        const opt = new Option();
        opt.style.color = name.toLowerCase().trim();
        if (!opt.style.color) return null;

        // Convert computed color to hex via dummy canvas
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 1;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = opt.style.color;
        ctx.fillRect(0, 0, 1, 1);
        const [r, g, b] = ctx.getImageData(0, 0, 1, 1).data;
        const toHex = n => n.toString(16).padStart(2, '0').toUpperCase();
        return `#${toHex(r)}${toHex(g)}${toHex(b)}`;
    }

    // Deterministic FNV-1a Hash for novel/unmatched names -> Elegant HSL color
    function hashStringToColor(str) {
        let hash = 2166136261;
        for (let i = 0; i < str.length; i++) {
            hash ^= str.charCodeAt(i);
            hash = Math.imul(hash, 16777619);
        }
        const hue = Math.abs(hash) % 360;
        // Retail aesthetic: 65% saturation, 50% lightness (vibrant, rich, never washed out or muddy)
        return hslToHex(hue, 65, 50);
    }

    // Color Search Cache
    const searchCache = {};

    // Main Engine Object
    const ProductColorEngine = {
        /**
         * Search for colors by name using Meodai's Color Name API (https://api.color.pizza/v1/names/?name=...)
         * @param {string} name - Color name query (e.g. 'crimson', 'blue', 'rose gold', 'وردي')
         * @returns {Promise<{bestMatch: {name: string, hex: string, similarity: number}|null, suggestions: Array<{name: string, hex: string, similarity: number, tagline: string}>}>}
         */
        async searchByName(name) {
            if (!name || name.trim().length < 2) {
                return { bestMatch: null, suggestions: [] };
            }

            let query = name.trim();
            const normalized = normalizeText(query);
            const arabicToEnglishMap = {
                'وردي': 'pink', 'زهري': 'pink', 'بينك': 'pink', 'روز جولد': 'rose gold', 'وردي ذهبي': 'rose gold',
                'احمر': 'red', 'نبيتي': 'burgundy', 'عنابي': 'maroon', 'قرمزي': 'crimson', 'دم الغزال': 'crimson',
                'ازرق': 'blue', 'كحلي': 'navy', 'سماوي': 'sky blue', 'ثلجي': 'ice blue', 'سماوي ثلجي': 'ice blue',
                'اخضر': 'green', 'زمردي': 'emerald', 'زيتي': 'olive', 'زيتوني': 'olive', 'نعناعي': 'mint',
                'اصفر': 'yellow', 'ليموني': 'lemon', 'ذهبي': 'gold', 'جولد': 'gold', 'خردلي': 'mustard',
                'برتقالي': 'orange', 'مشمشي': 'peach', 'خوخي': 'peach', 'مرجاني': 'coral',
                'بنفسجي': 'purple', 'موف': 'purple', 'لافندر': 'lavender', 'ارجواني': 'violet', 'نيلي': 'indigo',
                'اسود': 'black', 'فحمي': 'charcoal', 'فضي': 'silver', 'رمادي': 'gray', 'تيتانيوم': 'titanium',
                'ابيض': 'white', 'لؤلؤي': 'pearl', 'عاجي': 'ivory', 'كريمي': 'cream', 'بيج': 'beige',
                'بني': 'brown', 'شوكولاته': 'chocolate', 'كراميل': 'caramel', 'عسلي': 'honey',
                'تركواز': 'turquoise', 'فيروزي': 'turquoise', 'بترولي': 'petrol'
            };

            if (arabicToEnglishMap[normalized]) {
                query = arabicToEnglishMap[normalized];
            } else {
                for (const [ar, en] of Object.entries(arabicToEnglishMap)) {
                    if (normalized.includes(ar)) {
                        query = en;
                        break;
                    }
                }
            }

            if (query.length < 3) {
                return { bestMatch: null, suggestions: [] };
            }

            const cacheKey = 'search_' + query.toLowerCase();
            if (searchCache[cacheKey]) {
                return searchCache[cacheKey];
            }

            try {
                const url = `https://api.color.pizza/v1/names/?name=${encodeURIComponent(query)}`;
                const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!response.ok) return { bestMatch: null, suggestions: [] };
                const data = await response.json();
                const colors = (data.colors || []).slice(0, 6).map(c => ({
                    name: c.name,
                    hex: (c.hex || '').toUpperCase(),
                    similarity: c.similarity || 0,
                    tagline: c.tagline || ''
                }));

                const bestMatch = colors.length > 0 && colors[0].similarity >= 0.75 ? colors[0] : (colors[0] || null);
                const result = { bestMatch, suggestions: colors };
                searchCache[cacheKey] = result;
                return result;
            } catch (err) {
                console.warn('[ColorSearchAPI] Search failed:', err);
                return { bestMatch: null, suggestions: [] };
            }
        },

        /**
         * Resolve any color string to a valid #HEX code and metadata.
         * @param {string} input - The typed color name or hex code.
         * @returns {{ hex: string, source: string, isMatch: boolean, label: string }}
         */
        resolve(input) {
            if (!input || !input.trim()) {
                return { hex: '#1E293B', source: 'default', isMatch: false, label: '' };
            }

            const raw = input.trim();

            // 1. Direct HEX string entered (e.g. #F472B6 or F472B6)
            const cleanHex = raw.replace(/^#/, '');
            if (/^[0-9A-Fa-f]{6}$/.test(cleanHex)) {
                return { hex: `#${cleanHex.toUpperCase()}`, source: 'hex', isMatch: true, label: 'HEX' };
            }
            if (/^[0-9A-Fa-f]{3}$/.test(cleanHex)) {
                const fullHex = cleanHex.split('').map(c => c + c).join('').toUpperCase();
                return { hex: `#${fullHex}`, source: 'hex', isMatch: true, label: 'HEX' };
            }

            const normalized = normalizeText(raw);

            // 2. Exact match in Bilingual Retail Dictionary
            if (DICTIONARY[normalized]) {
                return { hex: DICTIONARY[normalized], source: 'dictionary', isMatch: true, label: raw };
            }

            // 3. Modifier Analysis (e.g. "light blue", "وردي فاتح", "dark green", "أخضر غامق")
            const lightModifiers = ['فاتح', 'ناعم', 'باستيل', 'light', 'pale', 'soft', 'pastel'];
            const darkModifiers = ['غامق', 'داكن', 'dark', 'deep'];
            const brightModifiers = ['فاقع', 'صارخ', 'bright', 'vibrant', 'neon'];

            let isLight = false;
            let isDark = false;
            let isBright = false;
            let strippedName = normalized;

            for (const mod of lightModifiers) {
                if (strippedName.includes(mod)) {
                    isLight = true;
                    strippedName = strippedName.replace(mod, '').trim();
                    break;
                }
            }
            if (!isLight) {
                for (const mod of darkModifiers) {
                    if (strippedName.includes(mod)) {
                        isDark = true;
                        strippedName = strippedName.replace(mod, '').trim();
                        break;
                    }
                }
            }
            for (const mod of brightModifiers) {
                if (strippedName.includes(mod)) {
                    isBright = true;
                    strippedName = strippedName.replace(mod, '').trim();
                    break;
                }
            }

            // Check if stripped base matches dictionary
            if (DICTIONARY[strippedName]) {
                let baseHsl = hexToHsl(DICTIONARY[strippedName]);
                if (isLight) baseHsl.l = Math.min(88, baseHsl.l + 18);
                if (isDark) baseHsl.l = Math.max(16, baseHsl.l - 20);
                if (isBright) baseHsl.s = Math.min(100, baseHsl.s + 25);
                return {
                    hex: hslToHex(baseHsl.h, baseHsl.s, baseHsl.l),
                    source: 'modifier',
                    isMatch: true,
                    label: raw
                };
            }

            // 4. Token Substring Search: check if input contains any recognized color word
            // Sort keys by length descending to match longest phrases first (e.g. "rose gold" before "gold")
            const keys = Object.keys(DICTIONARY).sort((a, b) => b.length - a.length);
            for (const key of keys) {
                if (normalized.includes(key)) {
                    return { hex: DICTIONARY[key], source: 'dictionary_partial', isMatch: true, label: key };
                }
            }

            // 5. Standard CSS Color Name Detection (148 CSS named colors)
            const cssHex = parseCssColor(raw);
            if (cssHex) {
                return { hex: cssHex, source: 'css', isMatch: true, label: raw };
            }

            // 6. Algorithmic Procedural Hash Fallback (Every string reliably generates a color)
            const generatedHex = hashStringToColor(normalized);
            return { hex: generatedHex, source: 'generated', isMatch: false, label: raw };
        }
    };

    window.ProductColorEngine = ProductColorEngine;
})(window);
