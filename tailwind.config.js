import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        // View kini tinggal di dalam modul masing-masing (arsitektur HMVC),
        // jadi pemindaian kelas Tailwind harus ikut ke sana. Tanpa baris ini
        // seluruh kelas di halaman modul akan hilang dari CSS hasil build.
        './app/Modules/**/Views/**/*.blade.php',
    ],

    // Aplikasi hanya punya tema terang. Tanpa baris ini kelas dark: bawaan
    // Laravel ikut aktif mengikuti sistem operasi pengguna.
    darkMode: 'class',

    // Skala di bawah sengaja menimpa bawaan Tailwind, bukan menambah, supaya
    // seluruh halaman hanya punya satu set ukuran. Lihat DESIGN.md.
    theme: {
        fontSize: {
            xs: ['13px', '18px'],
            sm: ['14px', '21px'],
            base: ['16px', '25px'],
            lg: ['18px', '26px'],
            xl: ['22px', '28px'],
            '2xl': ['28px', '34px'],
        },
        borderRadius: {
            none: '0',
            sm: '8px',
            DEFAULT: '8px',
            md: '8px',
            lg: '8px',
            xl: '12px',
            '2xl': '12px',
            full: '9999px',
        },
        extend: {
            fontFamily: {
                sans: ['IBM Plex Sans Variable', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                gray: {
                    50: '#f8f9fc', 100: '#f1f3f9', 200: '#e4e8f2', 300: '#8791a7',
                    400: '#626b84', 500: '#5c6580', 600: '#475069', 700: '#343c54',
                    800: '#1a2035', 900: '#1a2035',
                },
                blue: { 50: '#eef1fd', 100: '#dfe5fb', 500: '#3b5bdb', 600: '#3b5bdb', 700: '#3049b8' },
                indigo: { 50: '#eef1fd', 600: '#3b5bdb', 700: '#3049b8' },
                green: { 50: '#ecf6ef', 100: '#dff0e4', 600: '#15803d', 700: '#116932' },
                red: { 50: '#fbecec', 100: '#f7dede', 500: '#b91c1c', 600: '#b91c1c', 700: '#991b1b' },
            },
            transitionDuration: { DEFAULT: '160ms', 150: '160ms', 200: '260ms', 300: '260ms' },
            transitionTimingFunction: { DEFAULT: 'cubic-bezier(.22, 1, .36, 1)' },
        },
    },

    plugins: [forms],
};
