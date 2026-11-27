// Tailwind Configuration for Shaabyati Storefront
window.tailwindConfig = {
    darkMode: "class",
    theme: {
        extend: {
            colors: {
                "on-error-container": "#93000a",
                "inverse-surface": "#213145",
                "on-primary-fixed-variant": "#3c475a",
                "inverse-primary": "#bcc7de",
                "surface-container-highest": "#d3e4fe",
                "secondary-container": "#FEA619",
                "on-secondary-container": "#3A2200",
                "on-surface-variant": "#475569",
                "on-primary-fixed": "#091426",
                "tertiary-fixed": "#6ffbbe",
                "on-tertiary-container": "#00a472",
                "tertiary-container": "#00301e",
                "error": "#ba1a1a",
                "primary": "#091426",
                "tertiary-fixed-dim": "#4edea3",
                "on-tertiary": "#ffffff",
                "on-primary": "#ffffff",
                "primary-fixed": "#d8e3fb",
                "surface-variant": "#d3e4fe",
                "secondary-fixed-dim": "#ffb95f",
                "on-secondary": "#ffffff",
                "background": "#F8FAFC",
                "secondary-fixed": "#ffddb8",
                "on-error": "#ffffff",
                "primary-fixed-dim": "#bcc7de",
                "on-tertiary-fixed-variant": "#005236",
                "surface": "#F8FAFC",
                "inverse-on-surface": "#eaf1ff",
                "secondary": "#FEA619",
                "surface-tint": "#545f73",
                "surface-container-lowest": "#ffffff",
                "outline": "#75777d",
                "on-secondary-fixed": "#2a1700",
                "tertiary": "#00190e",
                "surface-bright": "#f8f9ff",
                "error-container": "#ffdad6",
                "primary-container": "#132238",
                "surface-container": "#e5eeff",
                "outline-variant": "#c5c6cd",
                "on-background": "#0E1B2E",
                "surface-container-high": "#dce9ff",
                "on-primary-container": "#8B9EB7",
                "surface-container-low": "#eff4ff",
                "on-tertiary-fixed": "#002113",
                "on-secondary-fixed-variant": "#653e00",
                "on-surface": "#0E1B2E",
                "surface-dim": "#cbdbf5",
                // Redesign upgrades: marketing urgency & emerald retail
                "urgency": "#e11d48",
                "urgency-container": "#ffe4e6",
                "emerald-accent": "#059669",
                "emerald-container": "#ecfdf5"
            },
            boxShadow: {
                sm: "0 1px 3px 0 rgba(14, 27, 46, 0.05), 0 1px 2px -1px rgba(14, 27, 46, 0.03)",
                DEFAULT: "0 4px 14px -2px rgba(14, 27, 46, 0.08), 0 2px 6px -2px rgba(14, 27, 46, 0.04)",
                md: "0 10px 25px -4px rgba(14, 27, 46, 0.10), 0 4px 10px -3px rgba(14, 27, 46, 0.05)",
                lg: "0 18px 40px -6px rgba(14, 27, 46, 0.15), 0 8px 16px -4px rgba(14, 27, 46, 0.08)",
                "tinted-gold": "0 8px 24px -4px rgba(232, 151, 37, 0.30)",
                "tinted-primary": "0 14px 34px -4px rgba(14, 27, 46, 0.40)"
            },
            borderRadius: {
                DEFAULT: "0.25rem",
                lg: "0.5rem",
                xl: "0.75rem",
                "2xl": "1rem",
                full: "9999px"
            },
            spacing: {
                gutter: "0.75rem",
                "space-md": "0.75rem",
                "space-sm": "0.5rem",
                "space-xs": "0.25rem",
                margin: "0.75rem",
                "gutter-desktop": "1rem",
                "space-lg": "1rem",
                "margin-desktop": "1.5rem",
                "space-xl": "1.5rem"
            },
            fontFamily: {
                "label-badge": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "headline-sm": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "headline-lg": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "headline-xl-mobile": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "body-lg": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "headline-md": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "body-sm": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "price-lg": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "price-xl": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "label-button": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "headline-lg-mobile": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "body-md": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "price-sm": ["Plus Jakarta Sans", "Cairo", "sans-serif"],
                "headline-xl": ["Plus Jakarta Sans", "Cairo", "sans-serif"]
            },
            fontSize: {
                "label-badge": ["11px", {
                    lineHeight: "14px",
                    letterSpacing: "0.04em",
                    fontWeight: "800"
                }],
                "headline-sm": ["15px", {
                    lineHeight: "20px",
                    fontWeight: "600"
                }],
                "headline-lg": ["24px", {
                    lineHeight: "32px",
                    letterSpacing: "-0.02em",
                    fontWeight: "700"
                }],
                "headline-xl-mobile": ["26px", {
                    lineHeight: "32px",
                    letterSpacing: "-0.02em",
                    fontWeight: "800"
                }],
                "body-lg": ["15px", {
                    lineHeight: "24px",
                    fontWeight: "400"
                }],
                "headline-md": ["18px", {
                    lineHeight: "24px",
                    letterSpacing: "-0.01em",
                    fontWeight: "700"
                }],
                "body-sm": ["12px", {
                    lineHeight: "16px",
                    fontWeight: "400"
                }],
                "price-lg": ["18px", {
                    lineHeight: "22px",
                    fontWeight: "800"
                }],
                "price-xl": ["26px", {
                    lineHeight: "30px",
                    letterSpacing: "-0.02em",
                    fontWeight: "800"
                }],
                "label-button": ["13px", {
                    lineHeight: "16px",
                    letterSpacing: "0.01em",
                    fontWeight: "700"
                }],
                "headline-lg-mobile": ["20px", {
                    lineHeight: "26px",
                    letterSpacing: "-0.01em",
                    fontWeight: "700"
                }],
                "body-md": ["13px", {
                    lineHeight: "20px",
                    fontWeight: "400"
                }],
                "price-sm": ["13px", {
                    lineHeight: "16px",
                    fontWeight: "700"
                }],
                "headline-xl": ["44px", {
                    lineHeight: "52px",
                    letterSpacing: "-0.03em",
                    fontWeight: "800"
                }]
            }
        }
    }
};

if (typeof tailwind !== 'undefined') {
    tailwind.config = window.tailwindConfig;
}
