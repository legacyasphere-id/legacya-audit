/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.ts',
    './resources/**/*.vue',
  ],
  theme: {
    extend: {
      colors: {
        canvas: '#F5F0E8',
        surface: '#FAF7F2',
        hairline: '#D9CFBF',
        ink: '#181818',
        muted: '#57534E',
        navy: {
          DEFAULT: '#2F4F7F',
          dark: '#233B61',
          soft: '#E7EEF8',
        },
      },
      fontFamily: {
        display: ['"Instrument Serif"', 'Georgia', 'serif'],
        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
        mono: ['"JetBrains Mono"', 'monospace'],
      },
    },
  },
  plugins: [],
}
