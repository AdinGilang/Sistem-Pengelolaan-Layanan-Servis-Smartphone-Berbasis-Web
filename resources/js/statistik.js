/**
 * Grafik halaman statistik.
 *
 * Entry Vite tersendiri supaya Chart.js hanya diunduh di halaman ini. Ukuran
 * grafik ditentukan pembungkusnya di CSS (.grafik dan .donat).
 */

import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Filler,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
);

const WARNA = {
    biru:   '#3b5bdb',
    kuning: '#b45309',
    ungu:   '#6d28d9',
    hijau:  '#15803d',
    garis:  '#e4e8f2',
    label:  '#5c6580',
    navy:   '#1a2035',
};

const animasiMati = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

Chart.defaults.font.family = "'IBM Plex Sans Variable', system-ui, sans-serif";
Chart.defaults.font.size = 13;
Chart.defaults.color = WARNA.label;
Chart.defaults.maintainAspectRatio = false;

// Titik dan batang hanya tumbuh ke atas. Bila posisi mendatar ikut bergerak,
// grafik terlihat menumpuk di kiri sebelum menyebar.
if (animasiMati) {
    Chart.defaults.animation = false;
} else {
    // Ditambahkan, bukan diganti: Chart.js membaca nama opsi animasi dari objek ini.
    Object.assign(Chart.defaults.animation, { duration: 700, easing: 'easeOutQuart' });
    Chart.defaults.animations.numbers.properties = ['y', 'base', 'height', 'innerRadius', 'outerRadius', 'startAngle', 'endAngle', 'circumference'];
}

Object.assign(Chart.defaults.plugins.tooltip, {
    backgroundColor: WARNA.navy,
    padding: 12,
    cornerRadius: 8,
    displayColors: false,
    titleFont: { size: 13, weight: '400' },
    bodyFont: { size: 14, weight: '600' },
});

const angka = (nilai) => Number(nilai).toLocaleString('id-ID');
const rupiah = (nilai) => 'Rp ' + angka(nilai);

function rupiahRingkas(nilai) {
    if (nilai >= 1e9) return 'Rp ' + angka(nilai / 1e9) + ' M';
    if (nilai >= 1e6) return 'Rp ' + angka(nilai / 1e6) + ' jt';
    if (nilai >= 1e3) return 'Rp ' + angka(nilai / 1e3) + ' rb';
    return 'Rp ' + angka(nilai);
}

/** Garis tegak tipis pada bulan yang sedang ditunjuk. */
const garisTunjuk = {
    id: 'garisTunjuk',
    beforeDatasetsDraw({ ctx, tooltip, chartArea }) {
        const titik = tooltip?.getActiveElements?.()[0];
        if (!titik) return;
        ctx.save();
        ctx.strokeStyle = WARNA.label;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(titik.element.x, chartArea.top);
        ctx.lineTo(titik.element.x, chartArea.bottom);
        ctx.stroke();
        ctx.restore();
    },
};

const opsiBulanan = (formatSumbu, formatIsi) => ({
    interaction: { mode: 'index', intersect: false },
    layout: { padding: { top: 6 } },
    plugins: {
        tooltip: { callbacks: { label: (ctx) => formatIsi(ctx.parsed.y) } },
    },
    scales: {
        y: {
            beginAtZero: true,
            border: { display: false },
            grid: { color: WARNA.garis, drawTicks: false },
            ticks: { padding: 10, maxTicksLimit: 6, precision: 0, callback: formatSumbu },
        },
        x: {
            border: { color: WARNA.garis },
            grid: { display: false },
            ticks: { padding: 6, maxRotation: 0, autoSkipPadding: 8 },
        },
    },
});

function gambar(data) {
    const kanvas = (id) => document.getElementById(id);

    // Bulan yang belum tiba dikosongkan, bukan digambar sebagai nol.
    const sampaiKini = (nilai) => nilai.map((n, i) => (i < data.bulanTerakhir ? n : null));

    if (kanvas('chartServis')) {
        new Chart(kanvas('chartServis'), {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    data: sampaiKini(data.dataServis),
                    borderColor: WARNA.biru,
                    backgroundColor: 'rgba(59, 91, 219, .10)',
                    borderWidth: 2,
                    borderCapStyle: 'round',
                    borderJoinStyle: 'round',
                    pointBackgroundColor: WARNA.biru,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    pointHoverBorderWidth: 2,
                    pointHoverBackgroundColor: WARNA.biru,
                    pointHoverBorderColor: '#fff',
                    fill: true,
                    // Lengkung biasa bisa turun di bawah nol di antara dua bulan.
                    cubicInterpolationMode: 'monotone',
                    clip: 8,
                }],
            },
            options: opsiBulanan(angka, (n) => angka(n) + ' servis'),
            plugins: [garisTunjuk],
        });
    }

    if (kanvas('chartStatus')) {
        const total = data.statusData.reduce((a, b) => a + b, 0);

        new Chart(kanvas('chartStatus'), {
            type: 'doughnut',
            data: {
                labels: data.statusLabels,
                datasets: [{
                    data: data.statusData,
                    backgroundColor: [WARNA.kuning, WARNA.ungu, WARNA.hijau],
                    borderColor: '#fff',
                    borderWidth: 2,
                    hoverOffset: 4,
                }],
            },
            options: {
                cutout: '72%',
                layout: { padding: 4 },
                plugins: {
                    tooltip: {
                        callbacks: { label: (ctx) => `${angka(ctx.parsed)} servis (${Math.round((ctx.parsed / total) * 100)}%)` },
                    },
                },
            },
        });
    }

    if (kanvas('chartPendapatan')) {
        new Chart(kanvas('chartPendapatan'), {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    data: sampaiKini(data.dataPendapatan),
                    backgroundColor: WARNA.biru,
                    hoverBackgroundColor: '#3049b8',
                    borderRadius: { topLeft: 4, topRight: 4 },
                    borderSkipped: 'bottom',
                    maxBarThickness: 24,
                }],
            },
            options: opsiBulanan(rupiahRingkas, rupiah),
        });
    }
}

const sumber = document.getElementById('statistik-data');

if (sumber) {
    // Huruf dimuat dulu supaya lebar label sumbu tidak bergeser setelahnya.
    Promise.resolve(document.fonts?.load('13px "IBM Plex Sans Variable"'))
        .catch(() => {})
        .then(() => gambar(JSON.parse(sumber.textContent)));
}
