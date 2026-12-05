@extends('layouts.app')

@section('title', 'Struk Penjualan')
@section('subtitle', $transaksi->no_transaksi)

@section('content')
    <div class="mx-auto max-w-xl">
        @if(session('sukses_bayar'))
            <div class="alert-success mb-4 no-print">
                <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
                <div>
                    <p class="font-bold">Pembayaran berhasil</p>
                    <p class="text-xs">Stok telah diperbarui. Struk siap dicetak.</p>
                </div>
            </div>
        @endif

        <div class="mb-4 flex flex-wrap justify-center gap-2 no-print">
            <button type="button" onclick="window.print()" class="btn-primary"><x-icon name="printer" class="h-4 w-4" /> Cetak Struk</button>
            <a href="{{ route('pos.index') }}" class="btn-secondary"><x-icon name="cart" class="h-4 w-4" /> Transaksi Baru</a>
            <a href="{{ route('transaksi.show', $transaksi) }}" class="btn-ghost">Detail Transaksi</a>
        </div>

        <div class="struk-card mx-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="text-center">
                <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-xl bg-forest-950 text-brand-300">
                    <x-logo class="h-7 w-7" />
                </div>
                <p class="text-lg font-bold tracking-[0.18em] text-slate-900">TOKO SINAR MART</p>
                <p class="mt-1 text-xs text-slate-500">Jl. Mawar No. 12, Kota Contoh</p>
                <p class="text-xs text-slate-500">Telp. (021) 7453048</p>
            </div>

            <div class="my-4 border-t border-dashed border-slate-300"></div>

            <div class="space-y-1 font-mono text-xs text-slate-700">
                <div class="flex justify-between"><span>No</span><span>{{ $transaksi->no_transaksi }}</span></div>
                <div class="flex justify-between"><span>Tgl</span><span>{{ $transaksi->waktu->format('d/m/Y H:i') }}</span></div>
                <div class="flex justify-between"><span>Kasir</span><span>{{ $transaksi->shift?->kasir?->nama }}</span></div>
            </div>

            <div class="my-4 border-t border-dashed border-slate-300"></div>

            <div class="space-y-3">
                @foreach($transaksi->details as $detail)
                    <div class="font-mono text-xs">
                        <p class="font-semibold text-slate-800">{{ $detail->barang?->nama }}</p>
                        <div class="mt-0.5 flex justify-between text-slate-600">
                            <span>{{ $detail->jumlah }} x {{ number_format($detail->harga_satuan, 0, ',', '.') }}</span>
                            <span>{{ number_format($detail->subtotal(), 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="my-4 border-t border-dashed border-slate-300"></div>

            <div class="space-y-1.5 font-mono text-xs text-slate-700">
                <div class="flex justify-between"><span>Subtotal</span><span>{{ number_format($transaksi->subtotal, 0, ',', '.') }}</span></div>
                @if($transaksi->diskonOtomatis() > 0)
                    <div class="flex justify-between"><span>Diskon 5%</span><span>-{{ number_format($transaksi->diskonOtomatis(), 0, ',', '.') }}</span></div>
                @endif
                @if($transaksi->diskonManual() > 0)
                    <div class="flex justify-between"><span>Diskon manual</span><span>-{{ number_format($transaksi->diskonManual(), 0, ',', '.') }}</span></div>
                @endif
                <div class="flex justify-between border-t border-slate-300 pt-2 text-sm font-bold text-slate-900"><span>TOTAL</span><span>{{ number_format($transaksi->total, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>{{ strtoupper($transaksi->labelMetode()) }}</span><span>{{ number_format($transaksi->nominal_bayar, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Kembali</span><span>{{ number_format($transaksi->kembalian, 0, ',', '.') }}</span></div>
                @if($transaksi->referensi_bayar)
                    <div class="break-all pt-1 text-[10px] text-slate-500">Ref: {{ $transaksi->referensi_bayar }}</div>
                @endif
            </div>

            <div class="my-4 border-t border-dashed border-slate-300"></div>

            <div class="text-center font-mono text-[11px] text-slate-500">
                <p>Terima kasih, selamat belanja</p>
                <p class="mt-1">Barang yang sudah dibeli dapat diretur maks. 2 hari dengan struk.</p>
            </div>
        </div>

        @if($transaksi->status === 'diduga_duplikat')
            <div class="alert-warning mt-4 no-print">
                <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                <p>Transaksi ini ditandai sebagai <b>diduga duplikat</b> oleh Pemilik dan tetap tersimpan untuk keperluan audit.</p>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    // Kunci idempotensi sudah terpakai: hapus agar transaksi berikutnya mendapat kunci baru.
    const kunciTerpakai = @json($transaksi->kunci_idempoten);
    if (kunciTerpakai) {
        Object.keys(sessionStorage).forEach(k => {
            if (sessionStorage.getItem(k) === kunciTerpakai) sessionStorage.removeItem(k);
        });
    }
</script>
@endpush
