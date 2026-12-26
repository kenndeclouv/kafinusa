/**
 * Kamus Voice Order (Input Suara Pesanan)
 * -----------------------------------------------------------
 * Edit file ini kapan saja untuk menambah singkatan, istilah pasar,
 * atau plesetan yang sering salah didengar Google Speech (id-ID).
 *
 * Tidak perlu `npm run build` — cukup save lalu refresh halaman!
 * (Cache browser otomatis diperbarui lewat query ?v=filemtime)
 */
window.VOICE_PHRASE_MAP = [
    // === 1. KATEGORI & MERK ===
    [/\btepung\s*naga\s*terbang\b/gi, 'tne'],
    [/\bnaga\s*terbang\b/gi, 'tne'],
    [/\b(t\s*n\s*e|te\s*en\s*e)\b/gi, 'tne'],

    [/\b(daun|dan|down|daon|daung)?\s*(suji|suci|suj|suje)\b/gi, 'ds'],
    [/\b(d\s*s|de\s*es|des|daerah|bs|ps|ts)\s*(?=(25|50|2\s*5|5\s*0|2\s*1|5\s*1)\b)/gi, 'ds '],
    [/\b(d\s*s|de\s*es)\b/gi, 'ds'],

    [/\b(kapal|kpal|kapol|kapel)\b/gi, 'kpl'],
    [/\b(k\s*p\s*l|ka\s*pe\s*el)\b/gi, 'kpl'],

    [/\b(k\s*k|ka\s*ka|kaka)\b/gi, 'kk'],

    // Tambahkan alias kategori/merk baru di bawah sini, contoh:
    // [/\bcontoh\s*nama\b/gi, 'kode'],

    // === 2. UKURAN & PECAHAN ===
    [/\bseperempat\b/gi, '1/4'],
    [/\bsatu\s*per\s*empat\b/gi, '1/4'],
    [/\bsetengah\b/gi, '1/2'],
    [/\bsatu\s*per\s*dua\b/gi, '1/2'],
    [/\btiga\s*per\s*empat\b/gi, '3/4'],
    [/\bkecil\b/gi, 'kcl'],
    [/\bbesar\b/gi, 'bsr'],
    [/\bkilogram\b/gi, 'kg'],
    [/\bkilo\b/gi, 'kg'],
    [/\bempat\s*k\b/gi, '4k'],
    [/\bempat\s*kg\b/gi, '4k'],

    // === 3. ANGKA KATA (BAHASA INDONESIA) ===
    [/\bdua\s*puluh\s*lima\b/gi, '25'],
    [/\blima\s*puluh\b/gi, '50'],
    [/\bdua\s*puluh\b/gi, '20'],
    [/\bsepuluh\b/gi, '10'],
    [/\bsebelas\b/gi, '11'],
    [/\bdua\s*belas\b/gi, '12'],
    [/\btiga\s*belas\b/gi, '13'],
    [/\bempat\s*belas\b/gi, '14'],
    [/\blima\s*belas\b/gi, '15'],
    [/\benam\s*belas\b/gi, '16'],
    [/\btujuh\s*belas\b/gi, '17'],
    [/\bdelapan\s*belas\b/gi, '18'],
    [/\bsembilan\s*belas\b/gi, '19'],
    [/\btiga\s*puluh\b/gi, '30'],
    [/\bempat\s*puluh\b/gi, '40'],
    [/\benam\s*puluh\b/gi, '60'],
    [/\btujuh\s*puluh\b/gi, '70'],
    [/\bdelapan\s*puluh\b/gi, '80'],
    [/\bsembilan\s*puluh\b/gi, '90'],
    [/\bseratus\b/gi, '100'],
    [/\bsatu\b/gi, '1'],
    [/\bdua\b/gi, '2'],
    [/\btiga\b/gi, '3'],
    [/\bempat\b/gi, '4'],
    [/\blima\b/gi, '5'],
    [/\benam\b/gi, '6'],
    [/\btujuh\b/gi, '7'],
    [/\bdelapan\b/gi, '8'],
    [/\bsembilan\b/gi, '9'],

    // === 4. KATA SATUAN / PEMISAH (DIABAIKAN) ===
    [/\b(karung|sak|dus|ball|bal|pcs|biji|buah|bungkus|pak|pack|bks)\b/gi, ' '],
];

/**
 * Aturan tambahan untuk merapikan angka yang tergabung / terpisah oleh Google Speech.
 */
window.VOICE_POST_NORMALIZE = [
    // Gabung "ds 2 5" -> "ds 25", "ds 5 0" -> "ds 50" bila terucap per digit
    [/\bds\s*2\s*5\b/g, 'ds 25'],
    [/\bds\s*5\s*0\b/g, 'ds 50'],
    // Pisahkan angka yang menempel di kode: "ds251" -> "ds 25 1", "ds502" -> "ds 50 2"
    [/\b(ds)(25|50)(\d+)?\b/g, (_, a, b, c) => (c ? `${a} ${b} ${c}` : `${a} ${b}`)],
    // Google sering menggabung "ds 50 1" -> "ds 51", "ds 25 1" -> "ds 21"
    [/\bds\s*5([1-9])\b/g, 'ds 50 $1'],
    [/\bds\s*2([1-46-9])\b/g, 'ds 25 $1'],
];
