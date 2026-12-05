import type { Config } from 'tailwindcss'

export default {
  theme: {
    extend: {
      fontFamily: { sans: ['Mulish Variable', 'system-ui', 'sans-serif'] },
      colors: {
        primary: { DEFAULT: '#ff6622', 80: '#ffece3', 60: '#fff8f5', 600: '#c63a00' },
        ink: '#202830',
        muted: '#566371',
        canvas: '#f9fafb',
        border: '#e0e5e9',
      },
    },
  },
} satisfies Partial<Config>
