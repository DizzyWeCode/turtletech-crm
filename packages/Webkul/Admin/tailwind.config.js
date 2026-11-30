/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        "./src/Resources/**/*.blade.php",
        "./src/Resources/**/*.js",

        // Sibling packages (Lead, Contact, Quote, Product, ...) ship Blade views
        // that are rendered inside the Admin layout but live outside this
        // package. Without this glob their utility classes are never compiled.
        "../*/src/Resources/**/*.blade.php",
    ],

    theme: {
        container: {
            center: true,

            screens: {
                "4xl": "1920px",
            },

            padding: {
                DEFAULT: "16px",
            },
        },

        screens: {
            sm: "525px",
            md: "768px",
            lg: "1024px",
            xl: "1240px",
            "2xl": "1440px",
            "3xl": "1680px",
            "4xl": "1920px",
        },

        extend: {
            colors: {
                brandColor: "var(--brand-color)",

                /**
                 * TurtleTech design tokens (docs/DESIGN.md).
                 *
                 * `coral` is the Signal Coral accent, `navy`/`steel` are the
                 * Midnight Defense Navy canvas and the Tactical Steel Blue
                 * container tier. The `gray` ramp below carries the same
                 * palette through Krayin's existing utilities: light mode
                 * reads as the executive slate neutrals, dark mode as navy.
                 */
                coral: {
                    DEFAULT: "#EE3E38",
                    hover: "#D9302B",
                    tint: "rgba(238, 62, 56, 0.08)",
                },

                navy: {
                    DEFAULT: "#0B192C",
                    deep: "#101415",
                },

                steel: {
                    DEFAULT: "#1E293B",
                    low: "#16243A",
                },

                paper: "#F8FAFC",

                gray: {
                    50: "#F8FAFC",  /* executive light neutral  */
                    100: "#F1F5F9",
                    200: "#E2E8F0",  /* light hairline divider   */
                    300: "#CBD5E1",  /* light pill border        */
                    400: "#94A3B8",  /* muted metadata           */
                    500: "#64748B",
                    600: "#475569",  /* muted body on light      */
                    700: "#334155",
                    800: "#1E293B",  /* tactical steel blue      */
                    900: "#16243A",  /* dark container tier      */
                    950: "#0B192C",  /* midnight defense navy    */
                },
            },

            fontFamily: {
                sans: ['Inter', '"Plus Jakarta Sans"', "ui-sans-serif", "system-ui", "sans-serif"],
                display: ['"Plus Jakarta Sans"', "Inter", "ui-sans-serif", "system-ui", "sans-serif"],
                inter: ['Inter', "ui-sans-serif", "system-ui", "sans-serif"],
                icon: ['icomoon']
            },

            borderRadius: {
                // docs/DESIGN.md "rounded" tokens
                sm: "0.25rem",
                DEFAULT: "0.5rem",
                md: "0.75rem",
                lg: "1rem",
                xl: "1.5rem",
                "2xl": "1.75rem",
                "3xl": "2rem",
            },

            spacing: {
                // docs/DESIGN.md spatial rhythm (additive - px-4 & friends unchanged)
                xs: "0.375rem",
                sm: "0.75rem",
                md: "1.25rem",
                lg: "2rem",
                xl: "3.5rem",
                gutter: "1.25rem",
                "gutter-desktop": "2rem",
                margin: "1.5rem",
                "margin-desktop": "3.5rem",
            },
        },
    },
    
    darkMode: 'class',

    plugins: [],

    safelist: [
        {
            pattern: /icon-/,
        }
    ]
};