# DESIGN.md — Tiketku

> Situs tiket yang terasa seperti berdiri di depan papan keberangkatan terminal: jelas, tegas, dan selalu siap berangkat.

## 1. Visual Theme & Atmosphere

**Style**: Papan Terminal (Transit Signage × Swiss Grid, L2)
**Keywords**: papan keberangkatan, split-flap, peta jalur, kuning sinyal, tipografi rambu, grid tegas, tinta malam
**Tone**: lugas, percaya diri, fungsional, sedikit nostalgia terminal — NOT generik, NOT pastel, NOT gradien ungu SaaS, NOT kartu-kartu oranye e-commerce
**Feel**: Jam 05.40 di terminal: papan hitam berderak mengganti jadwal, lampu kuning menyala, dan Anda tahu persis harus ke jalur mana.

**Interaction Tier**: L2 Lancar
**Dependencies**: CSS + vanilla JS (IntersectionObserver, requestAnimationFrame). Tanpa GSAP/Lenis, tanpa library tambahan.

**Signature moments**
1. **Hero — Papan keberangkatan hidup**: panel tinta dengan baris jadwal nyata dari database; huruf berganti dengan efek *split-flap* dan rotasi otomatis tiap 6 detik.
2. **Scroll pertama — Pita jalur**: pita kuning lebar berisi nama kota raksasa yang bergeser terus (marquee CSS murni).
3. **Daftar rute — Peta jalur bento**: kartu rute tak sama besar dengan diagram garis transit + sorotan cahaya mengikuti kursor.
4. **Detail tersembunyi**: kode booking di e-tiket bisa diklik untuk disalin dan muncul cap stempel "DISALIN"; di footer, bus kecil melaju melintas saat footer terlihat.

## 2. Color Palette & Roles

```css
:root {
  /* Backgrounds */
  --bg: #f3f1ec;                 /* beton terang: latar halaman */
  --surface: #ffffff;            /* kartu/form */
  --surface-alt: #e9e6df;        /* section selang-seling */
  --surface-hover: #faf9f6;      /* hover permukaan */

  /* Papan (tinta malam) */
  --ink: #0e1a2b;                /* header, hero, papan, teks utama */
  --ink-2: #17283f;              /* panel di atas tinta */
  --ink-3: #22385a;              /* garis baris papan */
  --board-text: #f2e8c9;         /* huruf split-flap (putih hangat) */
  --board-dim: #8e9ab0;          /* label redup di papan */

  /* Borders */
  --border: #d9d5cc;
  --border-hover: #0e1a2b;

  /* Text */
  --text: #0e1a2b;
  --text-secondary: #46526a;
  --text-tertiary: #6b7489;

  /* Accent: kuning sinyal (satu-satunya warna aksi) */
  --signal: #ffc21a;
  --signal-hover: #ffd45c;
  --signal-press: #e6a800;
  --signal-ink: #0e1a2b;         /* teks di atas kuning */
  --signal-soft: #fff4cc;

  /* Warna jalur (penanda moda, bukan aksi) */
  --line-bus: #2f6bff;
  --line-shuttle: #12a57a;

  /* RGB variants for rgba() */
  --bg-rgb: 243, 241, 236;
  --ink-rgb: 14, 26, 43;
  --signal-rgb: 255, 194, 26;
  --line-bus-rgb: 47, 107, 255;

  /* Semantic */
  --success: #0f7a55;
  --success-soft: #e3f5ec;
  --error: #c8102e;
  --error-soft: #fde8eb;
  --warning: #9a6200;
  --warning-soft: #fff4cc;
}
```

**Color Rules:**
- Semua warna lewat variabel CSS; tidak ada hex di komponen.
- Kuning sinyal hanya untuk aksi utama, fokus, dan penanda aktif. Maksimal satu blok kuning besar per layar (pita jalur).
- Teks di atas kuning selalu `--signal-ink` (kontras 11:1). Kuning tidak pernah dipakai sebagai warna teks di atas putih.
- Merah (`--error`) hanya untuk error, countdown kritis, dan status batal.
- Biru/hijau jalur hanya untuk membedakan Bus vs Shuttle (garis, titik, badge), tidak untuk tombol.

## 3. Typography Rules

**Font Stack:**
```css
@import url('https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');

--font-display: "Barlow Condensed", "Arial Narrow", "Roboto Condensed", sans-serif;
--font-body: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
```

Barlow Condensed membawa karakter rambu jalan/papan terminal; Plus Jakarta Sans (dirancang untuk identitas kota Jakarta) jadi teks yang ramah dan mudah dibaca.

| Role | Font | Size | Weight | Line Height | Letter Spacing |
|------|------|------|--------|-------------|----------------|
| Hero H1 | Barlow Condensed, uppercase | clamp(3rem, 7vw, 5.75rem) | 700 | 0.92 | -0.005em |
| Section H2 | Barlow Condensed, uppercase | clamp(2rem, 4vw, 3rem) | 700 | 1 | 0 |
| H3 | Plus Jakarta Sans | 1.125rem | 700 | 1.3 | — |
| Body | Plus Jakarta Sans | 1rem (min 15px) | 400 | 1.6 | — |
| Label / eyebrow | Barlow Condensed, uppercase | .8rem | 600 | 1.2 | .12em |
| Angka papan / jam / kode | Barlow Condensed, `tabular-nums` | 1.1–2.5rem | 600 | 1 | .04em |

**Typography Rules:**
- Judul (H1/H2), jam, harga, dan kode booking memakai `--font-display` dengan `font-variant-numeric: tabular-nums`.
- Teks paragraf, form, dan tombol memakai `--font-body`.
- Uppercase hanya untuk display & label, tidak untuk paragraf.
- **NEVER use**: Inter, Roboto, Poppins, Montserrat, font serif, font script.

**Text Decoration:**
- Hero H1: tanpa gradien, tanpa bayangan. Satu kata kunci diberi *stabilo* kuning (blok `--signal` di belakang teks).
- H2: tanpa gradien; garis sinyal kuning 48×6px di atasnya yang tersapu masuk saat terlihat.
- H3: polos.

## 4. Component Stylings

### Buttons
```css
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 10px;
  min-height: 50px; padding: 0 22px; border: 2px solid var(--signal); border-radius: var(--radius-sm);
  background: var(--signal); color: var(--signal-ink);
  font: 700 1rem/1 var(--font-body); text-decoration: none; cursor: pointer;
  transition: background-color .15s ease, transform .15s ease, box-shadow .15s ease;
}
.btn:hover { background: var(--signal-hover); transform: translateY(-1px); box-shadow: 0 4px 0 var(--ink); }
.btn:active { background: var(--signal-press); transform: translateY(2px); box-shadow: 0 0 0 var(--ink); }
.btn:focus-visible { outline: 3px solid var(--ink); outline-offset: 3px; }
.btn:disabled { background: var(--surface-alt); border-color: var(--border); color: var(--text-tertiary); cursor: not-allowed; transform: none; box-shadow: none; }

.btn-outline { background: transparent; border-color: var(--ink); color: var(--ink); }
.btn-outline:hover { background: var(--ink); color: var(--board-text); }
```

### Cards
```css
.card {
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius);
  padding: 24px; transition: border-color .2s ease, transform .2s ease, box-shadow .2s ease;
}
.card:hover { border-color: var(--border-hover); }
.card:focus-within { border-color: var(--ink); box-shadow: 0 0 0 3px rgba(var(--signal-rgb), .55); }

/* Kartu sorotan (rute): cahaya mengikuti kursor */
.spot { position: relative; overflow: hidden; }
.spot::before {
  content: ""; position: absolute; inset: 0; pointer-events: none; opacity: 0; transition: opacity .25s ease;
  background: radial-gradient(320px circle at var(--mx, 50%) var(--my, 50%), rgba(var(--signal-rgb), .22), transparent 60%);
}
.spot:hover::before { opacity: 1; }
```

### Navigation
```css
.site-header { position: sticky; top: 0; z-index: 40; background: var(--ink); color: var(--board-text); transition: box-shadow .2s ease; }
.site-header .header-inner { height: 72px; transition: height .2s ease; }
.site-header.is-scrolled { box-shadow: 0 8px 24px rgba(var(--ink-rgb), .35); }
.site-header.is-scrolled .header-inner { height: 58px; }
.site-header nav a { color: var(--board-text); text-decoration: none; font-weight: 600; padding: 10px 2px; border-bottom: 2px solid transparent; }
.site-header nav a:hover, .site-header nav a[aria-current="page"] { border-bottom-color: var(--signal); }
.site-header nav a:focus-visible { outline: 2px solid var(--signal); outline-offset: 4px; }
```

### Links
```css
a { color: var(--ink); text-decoration-color: rgba(var(--ink-rgb), .35); text-underline-offset: 3px; }
a:hover { text-decoration-color: var(--signal); text-decoration-thickness: 3px; }
a:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; border-radius: 2px; }
```

### Tags / Badges
```css
.badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font: 600 .78rem/1 var(--font-display); letter-spacing: .1em; text-transform: uppercase; background: var(--surface-alt); color: var(--ink); }
.badge-bus::before, .badge-shuttle::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--line-bus); }
.badge-shuttle::before { background: var(--line-shuttle); }
```

### Papan keberangkatan (split-flap)
```css
.board { background: var(--ink); color: var(--board-text); border-radius: var(--radius-lg); border: 1px solid var(--ink-3); }
.board-row { display: grid; grid-template-columns: 4.5rem 1fr auto; gap: 14px; padding: 12px 18px; border-top: 1px solid var(--ink-3); }
.flap { display: inline-block; min-width: .62em; padding: 0 .04em; background: var(--ink-2); border-radius: 3px; text-align: center; font: 600 1.35rem/1.35 var(--font-display); }
.flap.is-flipping { animation: flap .32s cubic-bezier(.3,.7,.4,1) both; }
@keyframes flap { 0% { transform: rotateX(-90deg); } 100% { transform: rotateX(0); } }
```

### Forms
```css
.field input, .field select { min-height: 48px; border: 1.5px solid var(--border); border-radius: var(--radius-sm); background: var(--surface); font: 500 1rem var(--font-body); color: var(--text); }
.field input:hover, .field select:hover { border-color: var(--text-tertiary); }
.field input:focus, .field select:focus { outline: none; border-color: var(--ink); box-shadow: 0 0 0 3px rgba(var(--signal-rgb), .6); }
.field input:disabled { background: var(--surface-alt); color: var(--text-tertiary); }
```

## 5. Layout Principles

**Container:** max 1180px, padding 20px (mobile 16px). Narrow (form/akun/cek tiket): 560px.

**Spacing Scale:** 4 · 8 · 12 · 16 · 24 · 32 · 48 · 72 · 112. Section padding 72px (mobile 48px). Gap komponen 16–24px. Padding kartu 24px (mobile 18px).

**Radius:** `--radius-sm: 6px` (tombol, input), `--radius: 10px` (kartu), `--radius-lg: 16px` (papan, hero search).

**Grid:**
```css
.grid-12 { display: grid; grid-template-columns: repeat(12, 1fr); gap: 24px; }
.route-bento { display: grid; grid-template-columns: repeat(6, 1fr); grid-auto-rows: minmax(150px, auto); gap: 16px; }
.route-bento > :nth-child(1) { grid-column: span 3; grid-row: span 2; }
.route-bento > :nth-child(2), .route-bento > :nth-child(3) { grid-column: span 3; }
.route-bento > :nth-child(n+4) { grid-column: span 2; }
```

## 6. Depth & Elevation

| Level | Treatment | Use |
|-------|-----------|-----|
| Flat | border 1px `--border`, tanpa bayangan | kartu default, tabel |
| Lift | `0 4px 0 var(--ink)` (bayangan keras, offset) | hover tombol & kartu rute — gaya rambu, bukan blur lembut |
| Raised | `0 18px 40px rgba(var(--ink-rgb), .18)` | form pencarian hero, panel ringkasan booking |
| Overlay | `0 24px 60px rgba(var(--ink-rgb), .35)` | drawer filter mobile, toast |

## 7. Animation & Interaction

**Motion Philosophy**: Gerak mekanis yang bermakna — membalik, menyapu, melaju — hanya `transform`, `opacity`, `clip-path`. Tidak ada blur bergerak.
**Tier**: L2

### Dependencies
Tidak ada. Semua di `public/js/app.js` (vanilla, `defer`).

### Entrance Animation
```css
.reveal { opacity: 0; transform: translateY(18px); transition: opacity .6s ease, transform .6s cubic-bezier(.2,.7,.2,1); }
.reveal.is-in { opacity: 1; transform: none; }
.reveal-stagger > * { transition-delay: calc(var(--i, 0) * 70ms); }

/* H1 split-flap: tiap huruf membalik masuk */
.flip-title .ch { display: inline-block; transform-origin: 50% 60%; animation: flap .5s cubic-bezier(.3,.7,.4,1) both; animation-delay: calc(var(--i) * 28ms); }

/* H2: garis sinyal tersapu + judul terbuka dari bawah */
.section-title::before { content: ""; display: block; width: 48px; height: 6px; margin-bottom: 14px; background: var(--signal); transform: scaleX(0); transform-origin: left; transition: transform .5s ease .1s; }
.section-title > span { display: inline-block; clip-path: inset(0 0 100% 0); transform: translateY(.3em); transition: clip-path .6s ease, transform .6s ease; }
.is-in .section-title::before, .section-title.is-in::before { transform: scaleX(1); }
.is-in .section-title > span, .section-title.is-in > span { clip-path: inset(0); transform: none; }
```

### Scroll Behavior
```js
const io = new IntersectionObserver((entries) => entries.forEach((e) => {
  if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
}), { rootMargin: '0px 0px -10% 0px' });
document.querySelectorAll('.reveal, .section-title').forEach((el) => io.observe(el));

// Header mengecil + paralaks garis rute hero (rAF-throttled)
let ticking = false;
addEventListener('scroll', () => {
  if (ticking) return; ticking = true;
  requestAnimationFrame(() => {
    header.classList.toggle('is-scrolled', scrollY > 8);
    heroLines?.style.setProperty('--py', `${scrollY * 0.25}px`);
    ticking = false;
  });
}, { passive: true });
```

### Hover & Focus States
- Tombol: naik 1px + bayangan keras tinta; ditekan turun 2px.
- Kartu rute: sorotan kuning mengikuti kursor (`--mx/--my`, diperbarui lewat rAF), border jadi tinta.
- Tautan nav: garis bawah kuning.
- Semua elemen fokus: `outline` tinta atau kuning 2–3px, tidak pernah dihapus tanpa pengganti.

### Special Effects
- **Scramble teks**: nama kota di papan & eyebrow hero mengacak huruf A–Z sebelum mengunci ke teks asli (≤ 600ms, sekali saat masuk viewport).
- **Rotasi papan**: tiap 6 detik baris papan bergeser satu; hanya saat papan terlihat & tab aktif (`document.visibilityState`).
- **Garis rute latar hero**: SVG garis putus-putus dengan `stroke-dashoffset` bergerak pelan + paralaks.
- **Pita jalur**: `@keyframes marquee { to { transform: translateX(-50%); } }` 40 detik, berhenti saat hover.
- **Stempel salin** (e-tiket) dan **bus melintas** di footer.

### Reduced Motion
```css
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
  .reveal, .section-title > span { opacity: 1; transform: none; clip-path: none; }
  .marquee-track { animation: none; }
}
```
JS juga memeriksa `matchMedia('(prefers-reduced-motion: reduce)')`: tidak ada scramble, rotasi papan, atau paralaks.

## 8. Do's and Don'ts

### Do
- Tampilkan jam, harga, dan kode dengan angka tabular display — seperti papan sungguhan.
- Pakai data nyata (jadwal, rute, kota) di elemen dekoratif; papan hero menampilkan trip sebenarnya.
- Gunakan garis rute/titik halte sebagai motif berulang: hero, kartu hasil, detail trip, e-tiket.
- Pertahankan satu aksi kuning per area layar agar mata langsung tahu harus menekan apa.
- Pastikan semua teks di atas `--ink` memakai `--board-text` atau putih, kontras ≥ 7:1.
- Semua animasi dijalankan sekali atau hanya saat terlihat; hentikan saat tab tidak aktif.

### Don't
- ❌ Gradien ungu/biru generik, glassmorphism, atau blob blur di latar.
- ❌ Bayangan lembut besar di semua kartu — kedalaman pakai border dan bayangan keras.
- ❌ Emoji sebagai ikon; gunakan SVG inline.
- ❌ Lebih dari satu warna aksi; oranye lama tidak boleh tersisa.
- ❌ `filter: blur()` pada elemen bergerak, atau `backdrop-filter` di area scroll besar.
- ❌ Teks paragraf uppercase atau memakai font display condensed.
- ❌ Hex langsung di komponen; semua lewat variabel.
- ❌ Animasi yang menghalangi alur pesan (form, kursi, bayar harus langsung bisa dipakai tanpa menunggu animasi).
- ❌ Menghapus `outline` fokus.
- ❌ Gambar placeholder warna polos; ilustrasi dibuat dari SVG garis rute.

## 9. Responsive Behavior

**Breakpoints:**
| Name | Width | Key Changes |
|------|-------|-------------|
| Desktop | > 1024px | Hero 2 kolom (judul + papan), bento rute 6 kolom, hasil dengan filter kiri |
| Tablet | 721–1024px | Hero 1 kolom, papan di bawah judul, bento 2 kolom |
| Mobile | ≤ 720px | Bento 1 kolom, papan 3 baris, nav ringkas, CTA sticky bawah, filter jadi bottom-sheet |

**Touch Targets:** minimum 44×44px (tombol, kursi, link nav).
**Collapsing Strategy:** nav menjadi baris ikon/teks pendek; switcher Bus/Shuttle tetap terlihat; papan menyembunyikan kolom operator; pita jalur memakai teks lebih kecil.

```css
@media (max-width: 1024px) { .hero-grid { grid-template-columns: 1fr; } .route-bento { grid-template-columns: repeat(2, 1fr); } .route-bento > * { grid-column: span 1 !important; grid-row: auto !important; } }
@media (max-width: 720px) { .route-bento { grid-template-columns: 1fr; } .board-row { grid-template-columns: 3.6rem 1fr; } .board-row .board-op { display: none; } .section { padding: 48px 16px; } }
```
