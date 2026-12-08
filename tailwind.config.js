/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.jsx',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                canvas: '#F8FAFC',
                clinical: {
                    DEFAULT: '#005A9C',
                    dark: '#003B66',
                    soft: '#E8F1F9',
                },
                hygiene: {
                    DEFAULT: '#008B8B',
                    dark: '#005F5F',
                    soft: '#E6F4F4',
                },
                ink: '#0F172A',
                warning: '#D97706',
                success: '#15803D',
                line: '#E2E8F0',
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
            },
            boxShadow: {
                card: '0 18px 50px -28px rgba(15, 23, 42, 0.28)',
                dock: '0 24px 70px -32px rgba(0, 90, 156, 0.35)',
                focus: '0 0 0 4px rgba(0, 139, 139, 0.16)',
            },
            borderRadius: {
                '4xl': '2rem',
            },
            keyframes: {
                float: {
                    '0%, 100%': { transform: 'translateY(0px)' },
                    '50%': { transform: 'translateY(-8px)' },
                },
                pulseRing: {
                    '0%': { transform: 'scale(0.94)', opacity: '0.65' },
                    '70%': { transform: 'scale(1.06)', opacity: '0.15' },
                    '100%': { transform: 'scale(1.12)', opacity: '0' },
                },
            },
            animation: {
                float: 'float 6s ease-in-out infinite',
                'pulse-ring': 'pulseRing 2.8s ease-out infinite',
            },
        },
    },
    plugins: [],
};
