export default {
  content: ['./index.html', './src/**/*.{js,jsx}'],
  theme: {
    extend: {
      colors: {
        paper: '#f7f6f3',
        sunk: '#eeece8',
        ink: { DEFAULT: '#1c1b19', 2: '#5c5852', 3: '#76726b' },
        brand: { DEFAULT: '#2c5e47', dark: '#234c39' },
        danger: { DEFAULT: '#a0453c', dark: '#86382f' },
        warn: '#a8741a',
      },
      fontFamily: { sans: ['"Hanken Grotesk"', 'system-ui', 'sans-serif'] },
    },
  },
  plugins: [],
};