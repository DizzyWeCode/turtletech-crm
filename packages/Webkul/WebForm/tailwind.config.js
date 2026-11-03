/** @type {import('tailwindcss').Config} */
module.exports = {
    content: ["./src/Resources/**/*.blade.php", "./src/Resources/**/*.js"],

    theme: {
        container: {
            center: true,

            screens: {
                "2xl": "1920px",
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
            "2xl": "1920px",
        },

        extend: {
            colors: {
                // TurtleTech Signal Coral (docs/DESIGN.md)
                brandColor: '#EE3E38',

                coral: {
                    DEFAULT: '#EE3E38',
                    hover: '#D9302B',
                    tint: 'rgba(238, 62, 56, 0.08)',
                },

                navy: {
                    DEFAULT: '#0B192C',
                    deep: '#101415',
                },

                steel: {
                    DEFAULT: '#1E293B',
                    low: '#16243A',
                },

                paper: '#F8FAFC',

                // Light slate neutrals / navy dark tier (docs/DESIGN.md)
                gray: {
                    50: '#F8FAFC',
                    100: '#F1F5F9',
                    200: '#E2E8F0',
                    300: '#CBD5E1',
                    400: '#94A3B8',
                    500: '#64748B',
                    600: '#475569',
                    700: '#334155',
                    800: '#1E293B',
                    900: '#16243A',
                    950: '#0B192C',
                },
            },

            fontFamily: {
                sans: ['Inter', '"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                display: ['"Plus Jakarta Sans"', 'Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                inter: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                icon: ['icomoon']
            },

            borderRadius: {
                // docs/DESIGN.md "rounded" tokens
                sm: '0.25rem',
                DEFAULT: '0.5rem',
                md: '0.75rem',
                lg: '1rem',
                xl: '1.5rem',
                '2xl': '1.75rem',
                '3xl': '2rem',
            },

            spacing: {
                // docs/DESIGN.md spatial rhythm (additive - px-4 & friends unchanged)
                xs: '0.375rem',
                sm: '0.75rem',
                md: '1.25rem',
                lg: '2rem',
                xl: '3.5rem',
                gutter: '1.25rem',
                'gutter-desktop': '2rem',
                margin: '1.5rem',
                'margin-desktop': '3.5rem',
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