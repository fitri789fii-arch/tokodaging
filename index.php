<?php
require_once get_template_directory() . '/inc/products-data.php';

$step = sanitize_text_field($_GET['step'] ?? 'catalog');
$categories = nmb_get_categories();
$weightOptions = nmb_get_weight_options();
$allProducts = nmb_get_products();

$selectedCategory = sanitize_text_field($_GET['cat'] ?? 'Semua');
$searchQuery = sanitize_text_field($_GET['search_meat'] ?? '');

// Cari metadata kategori aktif (untuk banner gambar asli halaman jenis daging)
$activeCatInfo = $categories[0];
foreach ($categories as $c) {
    if ($c['name'] === $selectedCategory) {
        $activeCatInfo = $c;
        break;
    }
}

$filteredProducts = array_filter($allProducts, function($item) use ($selectedCategory, $searchQuery) {
    $matchCat = ($selectedCategory === 'Semua' || $item['category'] === $selectedCategory);
    $matchSearch = ($searchQuery === '' || stripos($item['name'], $searchQuery) !== false || stripos($item['desc'], $searchQuery) !== false);
    return $matchCat && $matchSearch;
});

$cart = $_SESSION['nmb_cart'] ?? [];
$totalItems = 0;
$subtotal = 0;
foreach ($cart as $item) {
    $totalItems += $item['qty'];
    $subtotal += ($item['unit_price'] * $item['qty']);
}
$shippingFee = ($subtotal > 0 && $subtotal < 250000) ? 15000 : 0;
$grandTotal = $subtotal + $shippingFee;

$flashMsg = $_SESSION['nmb_flash'] ?? '';
unset($_SESSION['nmb_flash']);

// Proses pembuatan invoice jika form checkout disubmit
$invoiceData = null;
if ($step === 'invoice' && $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($cart)) {
    $invoiceNo = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
    $paymentMethod = ($_POST['payment_method'] ?? 'QRIS') === 'COD' ? 'COD' : 'QRIS';
    $qrisPayload = "00020101021226580014ID.CO.QRIS.WWW0118936000000000000000520454115303360540" . $grandTotal . "5802ID5921NUSANTARA MEAT BUTCHER6008MAKASSAR62140110" . $invoiceNo . "6304";

    $invoiceData = [
        'invoice_no' => $invoiceNo,
        'customer_name' => sanitize_text_field($_POST['customer_name'] ?? ''),
        'customer_phone' => sanitize_text_field($_POST['customer_phone'] ?? ''),
        'customer_address' => sanitize_textarea_field($_POST['customer_address'] ?? ''),
        'notes' => sanitize_text_field($_POST['notes'] ?? '-'),
        'payment_method' => $paymentMethod,
        'cod_cash_note' => sanitize_text_field($_POST['cod_cash_note'] ?? 'Uang Pas'),
        'items' => $cart,
        'subtotal' => $subtotal,
        'shipping_fee' => $shippingFee,
        'grand_total' => $grandTotal,
        'qr_url' => "https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=" . urlencode($qrisPayload)
    ];

    $_SESSION['nmb_cart'] = [];
    $cart = [];
    $totalItems = 0;
}

$homeUrl = esc_url(home_url('/'));
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class('bg-stone-50 text-stone-800 font-sans'); ?>>
<?php wp_body_open(); ?>

    <!-- Navbar -->
    <header class="bg-red-900 text-white sticky top-0 z-40 shadow-md">
        <div class="max-w-7xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-4">
            <a href="<?= $homeUrl ?>" class="flex items-center gap-2.5">
                <span class="text-2xl">🥩</span>
                <div>
                    <h1 class="text-xl font-bold tracking-tight"><?php bloginfo('name'); ?></h1>
                    <p class="text-xs text-red-200">100% Halal • Rantai Dingin Higienis • QRIS & COD</p>
                </div>
            </a>

            <?php if ($step === 'catalog'): ?>
                <form method="GET" action="<?= $homeUrl ?>" class="flex-1 max-w-md flex">
                    <?php if ($selectedCategory !== 'Semua'): ?>
                        <input type="hidden" name="cat" value="<?= esc_attr($selectedCategory) ?>">
                    <?php endif; ?>
                    <input type="text" name="search_meat" value="<?= esc_attr($searchQuery) ?>"
                        placeholder="Cari wagyu, ayam kampung, salmon, iga..."
                        class="w-full px-4 py-2 rounded-l-lg text-stone-900 text-sm focus:outline-none">
                    <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-stone-950 font-semibold px-4 py-2 rounded-r-lg text-sm">
                        Cari
                    </button>
                </form>

                <a href="#keranjang" class="bg-red-800 hover:bg-red-700 border border-red-700 px-4 py-2 rounded-lg flex items-center gap-2 text-sm font-semibold">
                    <span>🛒 Keranjang</span>
                    <span class="bg-amber-400 text-stone-950 px-2 py-0.5 rounded-full text-xs font-bold">
                        <?= $totalItems ?>
                    </span>
                </a>
            <?php else: ?>
                <a href="<?= $homeUrl ?>" class="bg-red-800 hover:bg-red-700 px-4 py-2 rounded-lg text-sm font-semibold">
                    &larr; Kembali ke Katalog
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($flashMsg): ?>
        <div class="max-w-7xl mx-auto px-4 mt-4">
            <div class="bg-emerald-100 border border-emerald-400 text-emerald-800 px-4 py-3 rounded-lg flex justify-between items-center text-sm">
                <span>✅ <?= esc_html($flashMsg) ?></span>
                <a href="<?= esc_url(add_query_arg('step', 'checkout', $homeUrl)) ?>" class="font-bold underline">Lanjut Bayar &rarr;</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($step === 'invoice' && $invoiceData): ?>
        <!-- HALAMAN INVOICE QRIS & COD -->
        <main class="max-w-xl mx-auto py-10 px-4">
            <div class="bg-white rounded-2xl shadow-md border border-stone-200 overflow-hidden">
                <div class="<?= $invoiceData['payment_method'] === 'QRIS' ? 'bg-blue-900' : 'bg-emerald-800' ?> text-white p-6 text-center">
                    <span class="inline-block bg-white/20 text-xs font-bold px-3 py-1 rounded-full mb-2">
                        <?= esc_html($invoiceData['invoice_no']) ?>
                    </span>
                    <h2 class="text-2xl font-extrabold">
                        <?= $invoiceData['payment_method'] === 'QRIS' ? 'Menunggu Pembayaran QRIS' : 'Pesanan COD Berhasil Dibuat!' ?>
                    </h2>
                    <p class="text-sm text-white/80 mt-1">
                        <?= $invoiceData['payment_method'] === 'QRIS'
                            ? 'Silakan scan kode QR di bawah sebelum batas waktu berakhir.'
                            : 'Tim butcher kami segera menyiapkan daging segar Anda untuk dikirim.' ?>
                    </p>
                </div>

                <div class="p-6 space-y-6">
                    <?php if ($invoiceData['payment_method'] === 'QRIS'): ?>
                        <div class="bg-stone-50 border border-stone-200 rounded-xl p-5 text-center">
                            <div class="flex items-center justify-center gap-2 mb-2">
                                <span class="font-extrabold text-lg tracking-wider text-stone-900">QRIS</span>
                                <span class="text-xs bg-stone-200 px-2 py-0.5 rounded">GPN / Nasional</span>
                            </div>
                            <p class="text-xs text-stone-500 mb-3">NMID: ID1020268899001 • <?php bloginfo('name'); ?></p>

                            <div class="inline-block bg-white p-3 rounded-xl border border-stone-300 shadow-sm">
                                <img src="<?= esc_url($invoiceData['qr_url']) ?>" alt="QRIS Payment Code" class="w-52 h-52 mx-auto">
                            </div>

                            <div class="mt-4">
                                <p class="text-xs text-stone-500">Total yang harus dibayar:</p>
                                <p class="text-2xl font-extrabold text-red-800"><?= nmb_format_rupiah($invoiceData['grand_total']) ?></p>
                            </div>

                            <div class="mt-3 text-xs text-amber-700 bg-amber-50 border border-amber-200 py-2 px-3 rounded-lg">
                                Batas waktu pembayaran: <strong id="nmb-countdown">15:00</strong>
                            </div>

                            <button id="btn-confirm-qris" onclick="confirmQrisPaid()"
                                class="mt-4 w-full bg-blue-700 hover:bg-blue-800 text-white font-bold py-2.5 rounded-lg text-sm transition">
                                Saya Sudah Membayar (Simulasi Verifikasi)
                            </button>
                            <div id="qris-paid-badge" class="hidden mt-4 bg-emerald-100 text-emerald-800 font-bold py-2.5 px-4 rounded-lg text-sm">
                                ✅ Pembayaran QRIS Terverifikasi! Pesanan sedang diproses.
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm space-y-1">
                            <p class="font-bold text-amber-900">💵 Instruksi Pembayaran COD (Bayar di Tempat)</p>
                            <p class="text-amber-800">Siapkan uang tunai sebesar <strong><?= nmb_format_rupiah($invoiceData['grand_total']) ?></strong> saat kurir cold-box tiba.</p>
                            <p class="text-xs text-amber-700">Catatan Uang Tunai: <strong><?= esc_html($invoiceData['cod_cash_note']) ?></strong></p>
                        </div>
                    <?php endif; ?>

                    <div class="text-sm space-y-1.5 border-t border-stone-200 pt-4">
                        <h3 class="font-bold text-stone-900 mb-2">Detail Pengiriman</h3>
                        <p><span class="text-stone-500">Penerima:</span> <strong><?= esc_html($invoiceData['customer_name']) ?></strong> (<?= esc_html($invoiceData['customer_phone']) ?>)</p>
                        <p><span class="text-stone-500">Alamat:</span> <?= esc_html($invoiceData['customer_address']) ?></p>
                        <p><span class="text-stone-500">Catatan Potongan:</span> <?= esc_html($invoiceData['notes'] ?: '-') ?></p>
                        <p><span class="text-stone-500">Metode Bayar:</span> <strong><?= esc_html($invoiceData['payment_method']) ?></strong></p>
                    </div>

                    <div class="text-sm border-t border-stone-200 pt-4">
                        <h3 class="font-bold text-stone-900 mb-2">Rincian Daging Dipesan</h3>
                        <div class="space-y-3">
                            <?php foreach ($invoiceData['items'] as $item): 
                                $itemImg = !empty($item['image']) ? $item['image'] : ($item['fallback_image'] ?? '');
                                $itemFallback = $item['fallback_image'] ?? $itemImg;
                            ?>
                                <div class="flex items-center justify-between gap-3 text-stone-700">
                                    <div class="flex items-center gap-2.5">
                                        <img src="<?= esc_url($itemImg) ?>" onerror="this.onerror=null;this.src='<?= esc_url($itemFallback) ?>';" alt="<?= esc_attr($item['name']) ?>" class="w-12 h-12 rounded-lg object-cover border border-stone-200 shrink-0">
                                        <span><?= intval($item['qty']) ?>x <?= esc_html($item['name']) ?> (<?= esc_html($item['weight_label']) ?>)</span>
                                    </div>
                                    <span class="font-medium shrink-0"><?= nmb_format_rupiah($item['unit_price'] * $item['qty']) ?></span>
                                </div>
                            <?php endforeach; ?>
                            <div class="flex justify-between text-stone-500 pt-2 border-t">
                                <span>Ongkir Cold-Box</span>
                                <span><?= $invoiceData['shipping_fee'] === 0 ? 'GRATIS' : nmb_format_rupiah($invoiceData['shipping_fee']) ?></span>
                            </div>
                            <div class="flex justify-between font-extrabold text-base text-stone-900 pt-1">
                                <span>Total</span>
                                <span><?= nmb_format_rupiah($invoiceData['grand_total']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <a href="<?= $homeUrl ?>" class="flex-1 text-center bg-stone-800 hover:bg-stone-900 text-white font-semibold py-2.5 rounded-xl text-sm">
                            Kembali ke Katalog
                        </a>
                        <button onclick="window.print()" class="px-4 py-2.5 border border-stone-300 hover:bg-stone-50 rounded-xl text-sm font-semibold">
                            Cetak Struk
                        </button>
                    </div>
                </div>
            </div>
        </main>

    <?php elseif ($step === 'checkout' && !empty($cart)): ?>
        <!-- HALAMAN CHECKOUT QRIS & COD -->
        <main class="max-w-4xl mx-auto px-4 py-8 grid grid-cols-1 md:grid-cols-5 gap-8">
            <form method="POST" action="<?= esc_url(add_query_arg('step', 'invoice', $homeUrl)) ?>" class="md:col-span-3 bg-white p-6 rounded-xl border border-stone-200 shadow-sm space-y-5">
                <h2 class="text-xl font-bold border-b pb-3">1. Informasi Pengiriman</h2>

                <div>
                    <label class="block text-sm font-medium mb-1">Nama Lengkap Penerima *</label>
                    <input type="text" name="customer_name" required placeholder="Contoh: Budi Santoso"
                        class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Nomor WhatsApp Aktif *</label>
                    <input type="tel" name="customer_phone" required placeholder="Contoh: 081234567890"
                        class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Alamat Lengkap Pengiriman *</label>
                    <textarea name="customer_address" rows="3" required placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, patokan..."
                        class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Catatan Potongan (Opsional)</label>
                    <input type="text" name="notes" placeholder="Contoh: Potong dadu untuk rendang, pisahkan lemak..."
                        class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm">
                </div>

                <h2 class="text-xl font-bold border-b pb-3 pt-2">2. Pilih Metode Pembayaran</h2>

                <div class="space-y-3">
                    <label class="flex items-start gap-3 p-4 border-2 border-stone-200 rounded-xl cursor-pointer hover:border-red-700 has-[:checked]:border-red-800 has-[:checked]:bg-red-50/40">
                        <input type="radio" name="payment_method" value="QRIS" checked class="mt-1 accent-red-800" onchange="toggleCodOptions(false)">
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-stone-900">QRIS (Scan Instan)</span>
                                <span class="bg-blue-100 text-blue-800 text-xs font-bold px-2 py-0.5 rounded">Otomatis</span>
                            </div>
                            <p class="text-xs text-stone-500 mt-1">Bayar via GoPay, OVO, DANA, ShopeePay, BCA Mobile, Livin' by Mandiri, BRI, dll.</p>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-4 border-2 border-stone-200 rounded-xl cursor-pointer hover:border-red-700 has-[:checked]:border-red-800 has-[:checked]:bg-red-50/40">
                        <input type="radio" name="payment_method" value="COD" class="mt-1 accent-red-800" onchange="toggleCodOptions(true)">
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-stone-900">COD (Bayar di Tempat)</span>
                                <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2 py-0.5 rounded">Tunai ke Kurir</span>
                            </div>
                            <p class="text-xs text-stone-500 mt-1">Bayar tunai langsung saat paket daging tiba di rumah Anda.</p>

                            <div id="cod-extra" class="hidden mt-3 pt-3 border-t border-stone-200">
                                <label class="block text-xs font-semibold text-stone-700 mb-1">Persiapan Uang Tunai:</label>
                                <select name="cod_cash_note" class="w-full border border-stone-300 rounded-lg px-2.5 py-1.5 text-xs bg-white">
                                    <option value="Uang Pas">Saya menyiapkan uang pas</option>
                                    <option value="Pecahan Rp 100.000 (Butuh Kembalian)">Bawa kembalian untuk pecahan Rp 100.000</option>
                                    <option value="Pecahan Rp 200.000+ (Butuh Kembalian)">Bawa kembalian untuk pecahan besar</option>
                                </select>
                            </div>
                        </div>
                    </label>
                </div>

                <button type="submit" class="w-full bg-red-800 hover:bg-red-900 text-white font-bold py-3.5 rounded-xl text-base shadow transition">
                    Buat Pesanan Sekarang
                </button>
            </form>

            <div class="md:col-span-2 bg-white p-6 rounded-xl border border-stone-200 shadow-sm h-fit">
                <h3 class="font-bold text-lg border-b pb-3 mb-4">Ringkasan Pesanan</h3>
                <div class="space-y-3 text-sm">
                    <?php foreach ($cart as $item): 
                        $itemImg = !empty($item['image']) ? $item['image'] : ($item['fallback_image'] ?? '');
                        $itemFallback = $item['fallback_image'] ?? $itemImg;
                    ?>
                        <div class="flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5">
                                <img src="<?= esc_url($itemImg) ?>" onerror="this.onerror=null;this.src='<?= esc_url($itemFallback) ?>';" alt="<?= esc_attr($item['name']) ?>" class="w-14 h-14 rounded-lg object-cover border border-stone-200 shrink-0">
                                <div>
                                    <p class="font-medium leading-snug"><?= esc_html($item['name']) ?></p>
                                    <p class="text-xs text-stone-500"><?= intval($item['qty']) ?>x (<?= esc_html($item['weight_label']) ?>)</p>
                                </div>
                            </div>
                            <span class="font-semibold shrink-0"><?= nmb_format_rupiah($item['unit_price'] * $item['qty']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4 pt-4 border-t border-stone-200 space-y-2 text-sm">
                    <div class="flex justify-between text-stone-600">
                        <span>Subtotal Produk</span>
                        <span><?= nmb_format_rupiah($subtotal) ?></span>
                    </div>
                    <div class="flex justify-between text-stone-600">
                        <span>Ongkir Cold-Box</span>
                        <span><?= $shippingFee === 0 ? 'GRATIS' : nmb_format_rupiah($shippingFee) ?></span>
                    </div>
                    <div class="flex justify-between font-extrabold text-lg text-red-800 pt-2 border-t">
                        <span>Total Tagihan</span>
                        <span><?= nmb_format_rupiah($grandTotal) ?></span>
                    </div>
                </div>
            </div>
        </main>

    <?php else: ?>
        <!-- BANNER HALAMAN JENIS DAGING (Menampilkan Foto Asli Jenis Daging yang Sedang Dibuka) -->
        <section class="relative bg-stone-900 text-white overflow-hidden">
            <img src="<?= esc_url($activeCatInfo['image']) ?>"
                 onerror="this.onerror=null;this.src='<?= esc_url($activeCatInfo['fallback_image']) ?>';"
                 alt="<?= esc_attr($activeCatInfo['name']) ?>"
                 class="absolute inset-0 w-full h-full object-cover opacity-35">
            <div class="relative max-w-7xl mx-auto px-4 py-10 flex flex-col md:flex-row items-center justify-between gap-6">
                <div>
                    <span class="inline-block bg-amber-500 text-stone-950 text-xs font-bold px-3 py-1 rounded-full uppercase mb-3">
                        Kategori: <?= esc_html($activeCatInfo['name']) ?>
                    </span>
                    <h2 class="text-3xl md:text-4xl font-extrabold leading-tight">
                        <?= esc_html($activeCatInfo['banner_title']) ?>
                    </h2>
                    <p class="text-stone-200 mt-2 text-sm md:text-base max-w-xl">
                        <?= esc_html($activeCatInfo['banner_sub']) ?>
                    </p>
                </div>
                <div class="bg-black/55 backdrop-blur-sm border border-white/20 p-4 rounded-xl text-sm space-y-2 shrink-0">
                    <div class="flex items-center gap-2"><span>🚚</span> <span>Gratis Ongkir Cold-Box min. Rp 250.000</span></div>
                    <div class="flex items-center gap-2"><span>📱</span> <span>Mendukung Semua E-Wallet & M-Banking via QRIS</span></div>
                    <div class="flex items-center gap-2"><span>💵</span> <span>COD Tersedia — Cek Daging Baru Bayar</span></div>
                </div>
            </div>
        </section>

        <!-- NAVIGASI HALAMAN JENIS DAGING DENGAN FOTO ASLI MASING-MASING DAGING -->
        <section class="bg-white border-b border-stone-200 py-6">
            <div class="max-w-7xl mx-auto px-4">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-extrabold text-stone-900">Halaman Jenis Daging</h3>
                        <p class="text-xs text-stone-500">Pilih jenis daging untuk membuka katalog potongan daging segar</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                    <?php foreach ($categories as $catObj): 
                        $catName = $catObj['name'];
                        $isActive = ($selectedCategory === $catName);
                        $catUrl = add_query_arg(['cat' => $catName], $homeUrl);
                        if ($searchQuery) $catUrl = add_query_arg(['search_meat' => $searchQuery], $catUrl);
                    ?>
                        <a href="<?= esc_url($catUrl) ?>"
                           class="group rounded-xl overflow-hidden border-2 transition flex flex-col bg-stone-50 <?= $isActive ? 'border-red-800 ring-2 ring-red-800/20 shadow-md' : 'border-stone-200 hover:border-red-400' ?>">
                            <div class="relative h-28 w-full overflow-hidden bg-stone-200">
                                <img src="<?= esc_url($catObj['image']) ?>"
                                     onerror="this.onerror=null;this.src='<?= esc_url($catObj['fallback_image']) ?>';"
                                     alt="<?= esc_attr($catName) ?>"
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>
                                <span class="absolute bottom-2 left-2.5 right-2.5 text-white font-bold text-xs leading-tight">
                                    <?= esc_html($catName) ?>
                                </span>
                            </div>
                            <div class="px-2.5 py-2 text-[11px] leading-snug <?= $isActive ? 'bg-red-800 text-white font-medium' : 'text-stone-600' ?>">
                                <?= esc_html($catObj['desc']) ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- KATALOG PRODUK & KERANJANG BELANJA -->
        <main class="max-w-7xl mx-auto px-4 py-8 grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-bold text-stone-900">
                        <?= esc_html($selectedCategory) ?>
                        <span class="text-sm font-normal text-stone-500">(<?= count($filteredProducts) ?> pilihan daging)</span>
                    </h3>
                    <?php if ($searchQuery): ?>
                        <a href="<?= $homeUrl ?>" class="text-xs text-red-700 underline">Reset pencarian</a>
                    <?php endif; ?>
                </div>

                <?php if (empty($filteredProducts)): ?>
                    <div class="bg-white p-10 rounded-xl border border-stone-200 text-center">
                        <p class="text-stone-500">Produk daging yang Anda cari tidak ditemukan.</p>
                        <a href="<?= $homeUrl ?>" class="inline-block mt-3 text-red-800 font-semibold underline">Lihat Semua Daging</a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <?php foreach ($filteredProducts as $p): ?>
                            <div class="bg-white rounded-xl border border-stone-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col">
                                <!-- Foto Asli Daging -->
                                <div class="relative h-52 bg-stone-200 overflow-hidden">
                                    <img src="<?= esc_url($p['image']) ?>"
                                         onerror="this.onerror=null;this.src='<?= esc_url($p['fallback_image']) ?>';"
                                         alt="<?= esc_attr($p['name']) ?>"
                                         class="w-full h-full object-cover hover:scale-105 transition duration-300">
                                    <span class="absolute top-2.5 left-2.5 bg-stone-900/85 text-white text-xs px-2.5 py-1 rounded-md">
                                        <?= esc_html($p['category']) ?>
                                    </span>
                                    <?php if (!empty($p['badge'])): ?>
                                        <span class="absolute top-2.5 right-2.5 bg-amber-400 text-stone-950 text-xs font-bold px-2.5 py-1 rounded-md shadow-sm">
                                            <?= esc_html($p['badge']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="p-4 flex-1 flex flex-col justify-between">
                                    <div>
                                        <h4 class="font-bold text-base text-stone-900"><?= esc_html($p['name']) ?></h4>
                                        <p class="text-xs text-stone-500 mt-1 line-clamp-2"><?= esc_html($p['desc']) ?></p>
                                        <div class="mt-3 text-red-800 font-extrabold text-lg">
                                            <?= nmb_format_rupiah($p['price_per_kg']) ?> <span class="text-xs font-normal text-stone-500">/ 1 Kg</span>
                                        </div>
                                    </div>

                                    <form method="POST" action="" class="mt-4 pt-3 border-t border-stone-100 space-y-2">
                                        <input type="hidden" name="nmb_action" value="add">
                                        <input type="hidden" name="product_id" value="<?= intval($p['id']) ?>">

                                        <div class="flex gap-2">
                                            <select name="weight" class="flex-1 text-xs border border-stone-300 rounded-lg px-2 py-2 bg-stone-50">
                                                <?php foreach ($weightOptions as $wKey => $wInfo): 
                                                    $calcPrice = round($p['price_per_kg'] * $wInfo['multiplier']);
                                                ?>
                                                    <option value="<?= esc_attr($wKey) ?>" <?= $wKey === '500g' ? 'selected' : '' ?>>
                                                        <?= esc_html($wInfo['label']) ?> — <?= nmb_format_rupiah($calcPrice) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="number" name="qty" value="1" min="1" max="50"
                                                class="w-16 text-xs border border-stone-300 rounded-lg px-2 py-2 text-center">
                                        </div>

                                        <button type="submit" class="w-full bg-red-800 hover:bg-red-900 text-white font-semibold py-2 rounded-lg text-sm transition">
                                            + Tambah ke Keranjang
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SIDEBAR KERANJANG BELANJA (Menampilkan Foto Asli Setiap Daging yang Dimasukkan ke Keranjang) -->
            <aside id="keranjang" class="lg:col-span-1">
                <div class="bg-white rounded-xl border border-stone-200 p-5 shadow-sm sticky top-24">
                    <div class="flex items-center justify-between border-b border-stone-200 pb-3 mb-4">
                        <h3 class="font-bold text-lg">🛒 Keranjang Belanja</h3>
                        <?php if (!empty($cart)): ?>
                            <a href="<?= esc_url(add_query_arg('nmb_action', 'clear')) ?>" class="text-xs text-red-600 hover:underline">Kosongkan</a>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($cart)): ?>
                        <div class="text-center py-8 text-stone-400 text-sm">
                            <p class="text-3xl mb-2">🥩</p>
                            <p>Keranjang masih kosong.</p>
                            <p class="text-xs mt-1">Pilih potongan daging favorit Anda di katalog.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                            <?php foreach ($cart as $item): 
                                $prodRef = nmb_get_product_by_id($item['product_id'] ?? 0);
                                $cartImg = !empty($item['image']) ? $item['image'] : ($prodRef['image'] ?? '');
                                $cartFallback = !empty($item['fallback_image']) ? $item['fallback_image'] : ($prodRef['fallback_image'] ?? $cartImg);
                            ?>
                                <div class="flex items-center gap-3 border-b border-stone-100 pb-3">
                                    <!-- Foto Asli Daging di Keranjang -->
                                    <div class="relative w-16 h-16 rounded-lg overflow-hidden bg-stone-200 border border-stone-200 shrink-0">
                                        <img src="<?= esc_url($cartImg) ?>"
                                             onerror="this.onerror=null;this.src='<?= esc_url($cartFallback) ?>';"
                                             alt="<?= esc_attr($item['name']) ?>"
                                             class="w-full h-full object-cover">
                                    </div>

                                    <!-- Detail Item Keranjang -->
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-stone-900 leading-snug truncate" title="<?= esc_attr($item['name']) ?>">
                                            <?= esc_html($item['name']) ?>
                                        </p>
                                        <p class="text-xs text-stone-500 mt-0.5">
                                            <?= esc_html($item['weight_label']) ?> • <span class="font-semibold text-red-800"><?= nmb_format_rupiah($item['unit_price']) ?></span>
                                        </p>
                                        <div class="flex items-center justify-between mt-1.5">
                                            <div class="flex items-center gap-1.5">
                                                <a href="<?= esc_url(add_query_arg(['nmb_action' => 'update', 'key' => $item['key'], 'delta' => -1])) ?>"
                                                   class="w-6 h-6 bg-stone-200 hover:bg-stone-300 rounded text-center text-sm font-bold leading-6">-</a>
                                                <span class="text-xs font-bold w-5 text-center"><?= intval($item['qty']) ?></span>
                                                <a href="<?= esc_url(add_query_arg(['nmb_action' => 'update', 'key' => $item['key'], 'delta' => 1])) ?>"
                                                   class="w-6 h-6 bg-stone-200 hover:bg-stone-300 rounded text-center text-sm font-bold leading-6">+</a>
                                            </div>
                                            <a href="<?= esc_url(add_query_arg(['nmb_action' => 'remove', 'key' => $item['key']])) ?>"
                                               class="text-[11px] text-stone-400 hover:text-red-600">Hapus</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="mt-4 pt-3 border-t border-stone-200 space-y-1.5 text-sm">
                            <div class="flex justify-between text-stone-600">
                                <span>Subtotal</span>
                                <span><?= nmb_format_rupiah($subtotal) ?></span>
                            </div>
                            <div class="flex justify-between text-stone-600">
                                <span>Ongkir Cold-Chain</span>
                                <span><?= $shippingFee === 0 ? '<span class="text-emerald-600 font-semibold">GRATIS</span>' : nmb_format_rupiah($shippingFee) ?></span>
                            </div>
                            <div class="flex justify-between font-extrabold text-base text-stone-900 pt-2 border-t border-stone-200">
                                <span>Total Bayar</span>
                                <span class="text-red-800"><?= nmb_format_rupiah($grandTotal) ?></span>
                            </div>
                        </div>

                        <a href="<?= esc_url(add_query_arg('step', 'checkout', $homeUrl)) ?>"
                           class="mt-5 block w-full text-center bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl shadow transition">
                            Checkout (QRIS / COD) &rarr;
                        </a>
                    <?php endif; ?>
                </div>
            </aside>
        </main>
    <?php endif; ?>

    <footer class="bg-stone-900 text-stone-400 text-xs text-center py-6 mt-12">
        <p>&copy; <?= date('Y') ?> <?php bloginfo('name'); ?>. Daging Segar Halal dengan Pembayaran QRIS & COD.</p>
    </footer>

    <script>
        function toggleCodOptions(isCod) {
            const extra = document.getElementById('cod-extra');
            if (extra) {
                isCod ? extra.classList.remove('hidden') : extra.classList.add('hidden');
            }
        }

        let seconds = 15 * 60;
        const countdownEl = document.getElementById('nmb-countdown');
        if (countdownEl) {
            setInterval(() => {
                if (seconds <= 0) return;
                seconds--;
                const m = String(Math.floor(seconds / 60)).padStart(2, '0');
                const s = String(seconds % 60).padStart(2, '0');
                countdownEl.textContent = `${m}:${s}`;
            }, 1000);
        }

        function confirmQrisPaid() {
            const btn = document.getElementById('btn-confirm-qris');
            const badge = document.getElementById('qris-paid-badge');
            if (btn) btn.classList.add('hidden');
            if (badge) badge.classList.remove('hidden');
        }
    </script>

<?php wp_footer(); ?>
</body>
</html>
