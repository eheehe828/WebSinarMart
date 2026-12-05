@extends('layouts.app')

@section('title', 'Kasir (POS)')
@section('subtitle', 'Pindai barcode atau cari nama barang, lalu proses pembayaran')

@section('content')
    <div class="grid gap-5 xl:grid-cols-5">
        {{-- Kiri: pencarian & produk --}}
        <div class="space-y-4 xl:col-span-3">
            <div class="card card-body">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $shift->labelShift() }}</p>
                        <p class="text-sm font-bold text-slate-900">Kasir: {{ auth()->user()->nama }}</p>
                    </div>
                    <span class="badge-green"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Shift Aktif</span>
                </div>
                <div class="relative mt-4">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400"><x-icon name="search" class="h-5 w-5" /></span>
                    <input id="inputCari" type="text" autocomplete="off" autofocus placeholder="Scan barcode atau ketik nama barang... (Enter untuk tambah)"
                           class="input py-3 pl-11 pr-28 text-base">
                    <button type="button" onclick="cariBarang()" class="btn-primary btn-sm absolute inset-y-1.5 right-1.5">Cari</button>
                    <div id="hasilCari" class="absolute left-0 right-0 top-full z-20 mt-2 hidden max-h-80 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl"></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Tips: scanner barcode akan otomatis menekan Enter. Gunakan tombol produk di bawah untuk menambah cepat.</p>
            </div>

            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Produk Cepat</h2>
                        <p class="text-xs text-slate-500">Barang aktif dengan stok tersedia</p>
                    </div>
                </div>
                <div id="produkAwal" class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($produkAwal as $produk)
                        <button type="button"
                                class="group rounded-xl border border-slate-200 p-3 text-left transition hover:-translate-y-0.5 hover:border-brand-400 hover:bg-brand-50/40 hover:shadow-sm"
                                data-kode="{{ $produk->kode }}" data-nama="{{ $produk->nama }}" data-harga="{{ (float) $produk->harga_jual }}"
                                data-satuan="{{ $produk->satuan }}" data-stok="{{ $produk->stok }}" onclick="tambahDariTombol(this)">
                            <p class="line-clamp-2 min-h-[2.5rem] text-xs font-semibold text-slate-800">{{ $produk->nama }}</p>
                            <p class="mt-1 text-sm font-bold text-brand-700">Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">Stok {{ $produk->stok }} {{ $produk->satuan }}</p>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Keranjang</h2>
                        <p class="text-xs text-slate-500">Ubah qty atau hapus item sebelum pembayaran</p>
                    </div>
                    <button type="button" onclick="kosongkanKeranjang()" class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Kosongkan</button>
                </div>
                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="th">Barang</th>
                                <th class="th w-32">Qty</th>
                                <th class="th">Harga</th>
                                <th class="th text-right">Subtotal</th>
                                <th class="th w-12"></th>
                            </tr>
                        </thead>
                        <tbody id="keranjang" class="divide-y divide-slate-100">
                            <tr id="keranjangKosong"><td colspan="5" class="td py-10 text-center text-slate-500">Keranjang masih kosong. Scan atau pilih barang.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Kanan: pembayaran --}}
        <div class="xl:col-span-2">
            <div id="panelAntrean" class="card mb-4 hidden">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-4 py-3">
                    <div>
                        <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900">
                            <x-icon name="refresh" class="h-4 w-4 text-amber-600" /> Antrean Offline
                        </h2>
                        <p id="teksAntrean" class="text-xs text-slate-500">0 transaksi menunggu dikirim</p>
                    </div>
                    <button type="button" onclick="sinkronAntrean(false)" class="btn-secondary btn-sm">Kirim Ulang</button>
                </div>
                <ul id="daftarAntrean" class="divide-y divide-slate-100"></ul>
            </div>

            <form id="formCheckout" method="POST" action="{{ route('pos.checkout') }}" class="card sticky top-24">
                @csrf
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-base font-bold text-slate-900">Pembayaran</h2>
                    <p class="text-xs text-slate-500">Diskon 5% otomatis untuk belanja di atas Rp100.000</p>
                </div>

                <div class="space-y-4 p-5">
                    <div class="rounded-2xl bg-slate-900 p-5 text-white">
                        <p class="text-xs uppercase tracking-wider text-slate-400">Total Tagihan</p>
                        <p id="teksTotal" class="mt-1 text-3xl font-bold tracking-tight">Rp 0</p>
                        <div class="mt-4 space-y-1.5 text-sm">
                            <div class="flex justify-between text-slate-300"><span>Subtotal</span><span id="teksSubtotal">Rp 0</span></div>
                            <div class="flex justify-between text-emerald-300"><span>Diskon otomatis 5%</span><span id="teksDiskon">− Rp 0</span></div>
                            <div id="barisDiskonManual" class="hidden justify-between text-emerald-300"><span>Diskon manual</span><span id="teksDiskonManual">− Rp 0</span></div>
                        </div>
                    </div>

                    @if(auth()->user()->isPemilik())
                        <div>
                            <label class="label" for="diskonManual">Diskon Manual (khusus Pemilik)</label>
                            <input id="diskonManual" name="diskon_manual" type="number" min="0" step="1" value="0" class="input" oninput="render()">
                        </div>
                    @endif

                    <div>
                        <label class="label">Metode Pembayaran</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" data-metode="tunai" onclick="pilihMetode('tunai')" class="metode-btn rounded-xl border-2 border-brand-500 bg-brand-50 px-2 py-2.5 text-xs font-bold text-brand-700">Tunai</button>
                            <button type="button" data-metode="qris" onclick="pilihMetode('qris')" class="metode-btn rounded-xl border-2 border-slate-200 px-2 py-2.5 text-xs font-bold text-slate-500">QRIS</button>
                            <button type="button" data-metode="transfer" onclick="pilihMetode('transfer')" class="metode-btn rounded-xl border-2 border-slate-200 px-2 py-2.5 text-xs font-bold text-slate-500">Transfer</button>
                        </div>
                        <input type="hidden" name="metode_bayar" id="metodeBayar" value="tunai">
                    </div>

                    <div id="panelTunai">
                        <label class="label" for="nominalBayar">Uang Diterima (Rp)</label>
                        <input id="nominalBayar" name="nominal_bayar" type="number" min="0" step="1" value="" class="input text-lg font-bold" oninput="render()" placeholder="0">
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <button type="button" onclick="isiNominal('pas')" class="btn-secondary btn-sm">Uang Pas</button>
                            <button type="button" onclick="isiNominal(50000)" class="btn-secondary btn-sm">50.000</button>
                            <button type="button" onclick="isiNominal(100000)" class="btn-secondary btn-sm">100.000</button>
                            <button type="button" onclick="isiNominal(120000)" class="btn-secondary btn-sm">120.000</button>
                        </div>
                        <div class="mt-3 flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                            <span class="text-sm text-slate-600">Kembalian</span>
                            <span id="teksKembalian" class="text-lg font-bold text-slate-900">Rp 0</span>
                        </div>
                        <p id="peringatanBayar" class="mt-2 hidden text-xs font-semibold text-rose-600">Nominal kurang dari total tagihan.</p>
                    </div>

                    <div id="panelNonTunai" class="hidden">
                        <label class="label" for="referensiBayar">Nomor Referensi / Bukti Bayar</label>
                        <input id="referensiBayar" name="referensi_bayar" type="text" class="input" placeholder="contoh: QRIS-20261205-001 / Transfer BCA 12345">
                        <p class="mt-1 text-xs text-slate-500">Kasir wajib memverifikasi bukti pembayaran sebelum menyimpan transaksi.</p>
                        <div class="mt-3">
                            <label class="label" for="nominalNonTunai">Nominal Diterima (Rp)</label>
                            <input id="nominalNonTunai" type="number" min="0" step="1" class="input" oninput="sinkronNonTunai()" placeholder="0">
                        </div>
                    </div>

                    <div id="peringatanStok" class="alert-error hidden"></div>

                    <input type="hidden" name="kunci_idempoten" id="kunciIdempoten">
                    <div id="hiddenItems"></div>

                    <button type="submit" id="tombolBayar" class="btn-primary w-full py-3 text-base" disabled>
                        <x-icon name="money" class="h-5 w-5" /> Proses Pembayaran
                    </button>
                    <p class="text-center text-[11px] text-slate-400">Transaksi lunas tidak dapat diubah atau dihapus. Koreksi hanya melalui retur.</p>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const cariUrl = @json(route('pos.cari'));
    const syncUrl = @json(route('sync.transaksi'));
    const csrfToken = @json(csrf_token());
    const shiftId = {{ $shift->id }};
    const queueKey = 'sinarmart-antrean-offline';
    let keranjang = [];
    let metode = 'tunai';
    let timerCari = null;
    let hasilTerakhir = [];

    const fmt = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Number(n) || 0));

    function kunciBaru() {
        const now = new Date();
        const sesi = now.getFullYear() + String(now.getMonth() + 1).padStart(2, '0') + String(now.getDate()).padStart(2, '0');
        return 'POS-' + sesi + '-' + (crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random().toString(16).slice(2));
    }

    let kunciTransaksi = kunciBaru();

    function tambahItem(kode, nama, harga, satuan, stok) {
        const ada = keranjang.find(item => item.kode === kode);
        if (ada) {
            if (ada.qty + 1 > ada.stok) { alert('Jumlah melebihi stok yang tersedia'); return; }
            ada.qty += 1;
        } else {
            if (stok < 1) { alert('Jumlah melebihi stok yang tersedia'); return; }
            keranjang.push({ kode, nama, harga: Number(harga), satuan, stok: Number(stok), qty: 1 });
        }
        document.getElementById('inputCari').value = '';
        document.getElementById('hasilCari').classList.add('hidden');
        render();
        document.getElementById('inputCari').focus();
    }

    function tambahDariTombol(btn) {
        tambahItem(btn.dataset.kode, btn.dataset.nama, btn.dataset.harga, btn.dataset.satuan, btn.dataset.stok);
    }

    function tambahDariHasil(index) {
        const item = hasilTerakhir[index];
        if (!item) return;
        tambahItem(item.kode, item.nama, item.harga_jual, item.satuan, item.stok);
    }

    function ubahQty(kode, nilai) {
        const item = keranjang.find(x => x.kode === kode);
        if (!item) return;
        let qty = parseInt(nilai || 0);
        if (isNaN(qty) || qty < 1) qty = 1;
        if (qty > item.stok) { alert('Jumlah melebihi stok yang tersedia'); qty = item.stok; }
        item.qty = qty;
        render();
    }

    function hapusItem(kode) {
        keranjang = keranjang.filter(x => x.kode !== kode);
        render();
    }

    function kosongkanKeranjang() {
        if (!keranjang.length) return;
        if (!confirm('Kosongkan seluruh keranjang?')) return;
        keranjang = [];
        render();
    }

    function hitung() {
        const subtotal = keranjang.reduce((s, i) => s + i.harga * i.qty, 0);
        const auto = subtotal > 100000 ? Math.round(subtotal * 0.05) : 0;
        const diskonManual = {{ auth()->user()->isPemilik() ? 'Math.max(0, Number(document.getElementById("diskonManual")?.value || 0))' : '0' }};
        const manual = Math.min(diskonManual, Math.max(0, subtotal - auto));
        const total = subtotal - auto - manual;
        return { subtotal, auto, manual, total };
    }

    function render() {
        const tbody = document.getElementById('keranjang');
        if (!keranjang.length) {
            tbody.innerHTML = '<tr id="keranjangKosong"><td colspan="5" class="td py-10 text-center text-slate-500">Keranjang masih kosong. Scan atau pilih barang.</td></tr>';
        } else {
            tbody.innerHTML = keranjang.map(item => `
                <tr>
                    <td class="td">
                        <p class="font-semibold text-slate-800">${item.nama}</p>
                        <p class="text-xs text-slate-500">${item.kode} · stok ${item.stok} ${item.satuan}</p>
                    </td>
                    <td class="td">
                        <input type="number" min="1" max="${item.stok}" value="${item.qty}" class="input input-sm w-20 text-center" onchange="ubahQty('${item.kode}', this.value)">
                    </td>
                    <td class="td">${fmt(item.harga)}</td>
                    <td class="td text-right font-semibold">${fmt(item.harga * item.qty)}</td>
                    <td class="td text-center">
                        <button type="button" onclick="hapusItem('${item.kode}')" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/></svg></button>
                    </td>
                </tr>`).join('');
        }

        const h = hitung();
        document.getElementById('teksSubtotal').textContent = fmt(h.subtotal);
        document.getElementById('teksDiskon').textContent = '− ' + fmt(h.auto);
        document.getElementById('teksTotal').textContent = fmt(h.total);
        const barisManual = document.getElementById('barisDiskonManual');
        if (barisManual) {
            barisManual.classList.toggle('hidden', h.manual <= 0);
            barisManual.classList.toggle('flex', h.manual > 0);
            document.getElementById('teksDiskonManual').textContent = '− ' + fmt(h.manual);
        }

        const nominal = Number(document.getElementById('nominalBayar')?.value || 0);
        const kembali = Math.max(0, nominal - h.total);
        document.getElementById('teksKembalian').textContent = fmt(kembali);
        document.getElementById('peringatanBayar').classList.toggle('hidden', metode !== 'tunai' || nominal <= 0 || nominal >= h.total);

        const tombol = document.getElementById('tombolBayar');
        tombol.disabled = keranjang.length === 0 || h.total <= 0;

        const stokBermasalah = keranjang.filter(i => i.qty > i.stok);
        const peringatan = document.getElementById('peringatanStok');
        if (stokBermasalah.length) {
            peringatan.classList.remove('hidden');
            peringatan.innerHTML = '<span class="font-bold">Jumlah melebihi stok yang tersedia</span><span>' + stokBermasalah.map(i => i.nama).join(', ') + '</span>';
            tombol.disabled = true;
        } else {
            peringatan.classList.add('hidden');
        }
    }

    function pilihMetode(m) {
        metode = m;
        document.getElementById('metodeBayar').value = m;
        document.querySelectorAll('.metode-btn').forEach(btn => {
            const aktif = btn.dataset.metode === m;
            btn.classList.toggle('border-brand-500', aktif);
            btn.classList.toggle('bg-brand-50', aktif);
            btn.classList.toggle('text-brand-700', aktif);
            btn.classList.toggle('border-slate-200', !aktif);
            btn.classList.toggle('text-slate-500', !aktif);
        });
        const tunai = m === 'tunai';
        document.getElementById('panelTunai').classList.toggle('hidden', !tunai);
        document.getElementById('panelNonTunai').classList.toggle('hidden', tunai);
        if (tunai) {
            document.getElementById('nominalNonTunai').value = '';
            document.getElementById('referensiBayar').value = '';
        } else {
            document.getElementById('nominalBayar').value = '';
            document.getElementById('referensiBayar').required = true;
            document.getElementById('nominalNonTunai').value = hitung().total || '';
        }
        render();
    }

    function sinkronNonTunai() {
        render();
    }

    function isiNominal(nilai) {
        const total = hitung().total;
        document.getElementById('nominalBayar').value = nilai === 'pas' ? total : nilai;
        render();
    }

    async function cariBarang() {
        const q = document.getElementById('inputCari').value.trim();
        if (!q) { document.getElementById('hasilCari').classList.add('hidden'); return; }
        const resp = await fetch(cariUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
        if (!resp.ok) return;
        const json = await resp.json();
        hasilTerakhir = json.data || [];
        const box = document.getElementById('hasilCari');
        if (!hasilTerakhir.length) {
            box.innerHTML = '<p class="px-3 py-4 text-center text-sm text-slate-500">Barang tidak ditemukan.</p>';
            box.classList.remove('hidden');
            return;
        }
        box.innerHTML = hasilTerakhir.map((item, idx) => `
            <button type="button" onclick="tambahDariHasil(${idx})" class="flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-left hover:bg-brand-50">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-800">${item.nama}</p>
                    <p class="text-xs text-slate-500">${item.kode} · stok ${item.stok} ${item.satuan}</p>
                </div>
                <p class="shrink-0 text-sm font-bold text-brand-700">${fmt(item.harga_jual)}</p>
            </button>`).join('');
        box.classList.remove('hidden');

        if (hasilTerakhir.length === 1) {
            tambahDariHasil(0);
        }
    }

    document.getElementById('inputCari').addEventListener('input', function () {
        clearTimeout(timerCari);
        timerCari = setTimeout(cariBarang, 300);
    });
    document.getElementById('inputCari').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (hasilTerakhir.length >= 1) tambahDariHasil(0); else cariBarang();
        }
        if (e.key === 'Escape') document.getElementById('hasilCari').classList.add('hidden');
    });

    document.getElementById('formCheckout').addEventListener('submit', function (e) {
        if (!keranjang.length) { e.preventDefault(); return; }
        const h = hitung();
        const stokBermasalah = keranjang.filter(i => i.qty > i.stok);
        if (stokBermasalah.length) { e.preventDefault(); alert('Jumlah melebihi stok yang tersedia'); return; }

        let nominal;
        if (metode === 'tunai') {
            nominal = Number(document.getElementById('nominalBayar').value || 0);
        } else {
            if (!document.getElementById('referensiBayar').value.trim()) { e.preventDefault(); alert('Nomor referensi pembayaran non-tunai wajib diisi.'); return; }
            nominal = Number(document.getElementById('nominalNonTunai').value || h.total);
        }
        if (nominal < h.total) { e.preventDefault(); alert('Nominal pembayaran kurang dari total tagihan.'); return; }

        // Jaringan terputus: simpan ke antrean lokal dengan nomor TRX/ID yang
        // sama, lalu kirim ulang lewat /sync/transaksi saat kembali online.
        if (!navigator.onLine) {
            e.preventDefault();
            simpanKeAntrean(nominal, h);
            return;
        }

        if (metode !== 'tunai') {
            document.getElementById('nominalBayar').removeAttribute('name');
            document.getElementById('nominalNonTunai').setAttribute('name', 'nominal_bayar');
        } else {
            document.getElementById('nominalNonTunai').removeAttribute('name');
            document.getElementById('nominalBayar').setAttribute('name', 'nominal_bayar');
        }

        const container = document.getElementById('hiddenItems');
        container.innerHTML = keranjang.map((item, i) => `
            <input type="hidden" name="items[${i}][kode]" value="${item.kode}">
            <input type="hidden" name="items[${i}][jumlah]" value="${item.qty}">`).join('');

        document.getElementById('kunciIdempoten').value = kunciTransaksi;
        document.getElementById('tombolBayar').disabled = true;
        document.getElementById('tombolBayar').innerHTML = 'Memproses...';
    });

    // ------------------------------------------------------------------
    // Antrean offline (Activity Diagram F / UC14)
    // ------------------------------------------------------------------
    function bacaAntrean() {
        try { return JSON.parse(localStorage.getItem(queueKey) || '[]'); } catch (e) { return []; }
    }

    function tulisAntrean(antrean) {
        localStorage.setItem(queueKey, JSON.stringify(antrean));
    }

    function simpanKeAntrean(nominal, h) {
        const antrean = bacaAntrean();
        antrean.push({
            payload: {
                kunci_idempoten: kunciTransaksi,
                shift_id: shiftId,
                waktu: new Date().toISOString().slice(0, 19).replace('T', ' '),
                items: keranjang.map(i => ({ kode: i.kode, jumlah: i.qty })),
                metode_bayar: metode,
                nominal_bayar: nominal,
                referensi_bayar: metode === 'tunai' ? null : (document.getElementById('referensiBayar').value.trim() || null),
            },
            label: keranjang.map(i => i.nama + ' ×' + i.qty).join(', '),
            total: h.total,
        });
        tulisAntrean(antrean);

        // Siapkan kunci baru untuk transaksi berikutnya, lalu bersihkan keranjang.
        kunciTransaksi = kunciBaru();
        document.getElementById('kunciIdempoten').value = kunciTransaksi;
        keranjang = [];
        document.getElementById('nominalBayar').value = '';
        document.getElementById('inputCari').value = '';
        render();
        renderAntrean();
        alert('Jaringan terputus. Transaksi disimpan di antrean lokal dan akan dikirim ulang dengan ID yang sama.');
    }

    function renderAntrean() {
        const antrean = bacaAntrean();
        const panel = document.getElementById('panelAntrean');
        if (!panel) return;
        panel.classList.toggle('hidden', antrean.length === 0);
        document.getElementById('teksAntrean').textContent = antrean.length + ' transaksi menunggu dikirim';
        document.getElementById('daftarAntrean').innerHTML = antrean.map((item, idx) => `
            <li class="flex items-center justify-between gap-3 px-4 py-3 text-xs">
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-800">${item.label}</p>
                    <p class="text-slate-500">${fmt(item.total)}${item.pesan ? ' · ' + item.pesan : ''}</p>
                </div>
                <button type="button" onclick="hapusAntrean(${idx})" class="text-rose-600 hover:underline">Hapus</button>
            </li>`).join('');
    }

    function hapusAntrean(index) {
        const antrean = bacaAntrean();
        antrean.splice(index, 1);
        tulisAntrean(antrean);
        renderAntrean();
    }

    async function sinkronAntrean(otomatis = false) {
        const antrean = bacaAntrean();
        if (!antrean.length) return;

        const sisa = [];
        for (const item of antrean) {
            try {
                const resp = await fetch(syncUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(item.payload),
                });
                if (!resp.ok) {
                    const json = await resp.json().catch(() => ({}));
                    item.pesan = json.message || ('Gagal (' + resp.status + ')');
                    sisa.push(item);
                }
            } catch (e) {
                sisa.push(item);
            }
        }

        tulisAntrean(sisa);
        renderAntrean();

        if (!otomatis) {
            if (!sisa.length) alert('Semua transaksi tertunda berhasil dikirim ulang.');
            else alert('Sebagian transaksi masih tertunda. Periksa koneksi lalu coba lagi.');
        }
    }

    // Inisialisasi
    document.getElementById('kunciIdempoten').value = kunciTransaksi;
    document.getElementById('nominalBayar').value = '';
    render();
    renderAntrean();
    window.addEventListener('online', () => sinkronAntrean(true));
</script>
@endpush
