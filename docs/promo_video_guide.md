# Panduan Penggunaan: Promo Video Smart PO Parser

## File Utama
- **Lokasi:** `promo-video.html` (di root proyek)
- **Format:** HTML5 standalone
- **Durasi:** 45 detik
- **Rasio:** 16:9 ( Fullscreen 1920x1080)

## Spesifikasi Teknis

### Warna Tema (Dark Mode Elegan)
| Elemen | Warna (Hex) | Fungsi |
|--------|-------------|--------|
| Background Utama | `#060b18` | Warna latar utama |
| Akcent Cyan | `#00d2d3` | Warna utama brand |
| Akcent Ringan | `#38bdf8` | Warna hover/saft |
| Teks Utama | `#f8fafc` | Warna teks utama |
| Teks Subsidiary | `#94a3b8` | Warna teks sekunder |
| Hover Background | `#16233d` | Warna saat hover |

### Teknologi yang Digunakan
- **HTML5:** Struktur semantik modern
- **CSS3:** Custom properties, animations, gradient
- **GSAP CDN:** `https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js`
- **Google Fonts:** Inter, Orbitron, Rajdhani
- **Tidak Menggunakan:** Emoji, gambar eksternal (hanya Inline SVG)

## Struktur Adegan

### Scene 1 (0-8 detik): Hook Pembuka
- Judul utama: "Kelola PO & Stok Gudang Cukup Lewat Chat WA"
- Subtitle penjelasan singkat
- Badge animasi:
  - `< 3 Detik` (warna hijau)
  - `100% Akurat` (warna cyan)

### Scene 2 (8-18 detik): Chat WhatsApp + Scan
- Simulasi konek WhatsApp
- Pesan pengguna: "STOK SEMEN 50KG..."
- Balasan bot: "PO Terbentuk"
- Animasi scan Surat Jalan dengan garis bergerak
- Foto dokumen yang diverifikasi

### Scene 3 (18-28 detik): Dashboard Stok
- Kartu dashboard dengan tema gelap
- Counter animasi menaik ke 365.00 sak
- Grid 3 kolom menampilkan:
  - PO Terbuka: 1.245
  - Stok Gudang: 89
  - Material Out: 365

### Scene 4 (28-36 detik): Penekanan Keamanan
- Judul: "8 Lapis Pengaman Stok & 3 Mesin AI"
- 6 elemen keamanan muncul bergantian:
  1. Progress-Gated Issue
  2. Hard Lock RAB
  3. Auto-Posting Jurnal
- 3 mesin AI muncul:
  1. AI Vision Extraction
  2. AI Variance Analysis
  3. AI Predictive Stock

### Scene 5 (36-45 detik): Call to Action
- Judul: "Siap Kelola Gudang Tanpa Perintah Rumit?"
- Tombol CTA: "Masuk ke Aplikasi Smart PO"
- Tombol klik simulasi efek hover

## Elemen Interaktif

### Tombol Mulai Presentasi
- Lokasi: Kiri bawah layar
- Teks: "MULAI PRESENTASI (FULLSCREEN)"
- Fungsi:
  - Membuka fullscreen mode
  - Memulai animasi video
  - Menghilang setelah klik

### Indikator Progress Bar
- Lokasi: Bawah layar
- Lebar: 80% dari lebar layar
- Efek: Filling animasi dari kiri ke kanan

### Tombol Putar/Ultra
- Lokasi: muncul setelah video selesai
- Ikon: Simbol putar dentro
- Fungsi: Keluar dari fullscreen mode

## Cara Pakai

### Di Desktop
1. Buka file `promo-video.html` di browser
2. Klik tombol "MULAI PRESENTASI (FULLSCREEN)" di kiri bawah
3. Video otomatis main dalam urutan adegan
4. Setelah selesai, klik tombol putar untuk exit fullscreen

### untuk Presentasi
1. Buka di browser Google Chrome/Edge/Firefox
2. Tekan F11 untuk masuk fullscreen manual (jika tombol tidak muncul)
3. Tekan ESC untuk keluar fullscreen

## Troubleshooting

### Video tidak muncul
- Pastikan browser mendukung HTML5
- Pastikan JavaScript diaktifkan
- Coba refresh halaman

### Fullscreen tidak berhasil
- Browser mungkin memblokir fullscreen
- Klik ikon fullscreen di browser
- Pastikan tidak ada popup blocker yang aktif

### Animasi tidak berjalan
- Pastikan koneksi internet aktif (GSAP CDN)
- Coba mode incognito

## Customisasi Warna

Jika ingin mengubah warna, edit di bagian `:root`:

```css
:root {
    --bg-deep: #060b18;
    --accent: #00d2d3;
    /* ... */
}
```

## Catatan Penting

1. **Tidak menggunakan emoji** - semua ikon menggunakan Inline SVG atau Unicode text
2. **Ringan** - tidak ada gambar eksternal, semua menggunakan CSS
3. **Profesional** - desain dark mode elegan sesuai landing page
4. **Autoclose** - tombol "MULAI PRESENTASI" menghilang setelah video mulai diputar

---

*Dibuat: 16 Desember 2026*
*Versi: 1.0*
*Author: Claude Code*