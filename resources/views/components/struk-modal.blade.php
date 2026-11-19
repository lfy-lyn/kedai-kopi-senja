@props(['pesanan'])

{{-- Modal struk. Semua angka dibaca dari kolom tersimpan (snapshot), bukan dihitung ulang dari tabel menu. --}}
@if ($pesanan)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4">
        <div class="bg-white rounded-xl border border-gray-200 shadow-lg w-full max-w-sm overflow-hidden">

            <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Struk Pesanan</h3>
                    <p class="text-xs text-gray-500">ORD-{{ str_pad($pesanan->id, 5, '0', STR_PAD_LEFT) }}</p>
                </div>

                <button type="button" wire:click="tutupStruk" class="text-gray-400 hover:text-gray-600 text-xl">
                    &times;
                </button>
            </div>

            <div class="p-5 space-y-4 text-sm">
                <div class="text-center">
                    <p class="font-bold text-gray-900">KEDAI KOPI SENJA</p>
                    <p class="text-xs text-gray-500">{{ $pesanan->created_at->format('d/m/Y H:i') }}</p>
                </div>

                <dl class="grid grid-cols-2 gap-y-1 text-xs text-gray-600">
                    <dt>Meja</dt>
                    <dd class="text-right font-medium text-gray-900">{{ $pesanan->nomor_meja }}</dd>
                    <dt>Dibuat oleh</dt>
                    <dd class="text-right font-medium text-gray-900">
                        {{ $pesanan->user->ISI_NAMA_KOLOM ?? '-' }}
                        <span class="text-gray-500">({{ ucfirst($pesanan->user->role ?? '-') }})</span>
                    </dd>
                    @if (($pesanan->user->role ?? null) === 'pelanggan')
                        <dt>No. HP</dt>
                        <dd class="text-right font-medium text-gray-900">{{ $pesanan->user->no_hp }}</dd>
                    @endif
                    <dt>Pembayaran</dt>
                    <dd class="text-right font-medium text-gray-900 uppercase">{{ $pesanan->metode_pembayaran }}</dd>
                    <dt>Status</dt>
                    <dd class="text-right font-medium text-gray-900">{{ ucfirst($pesanan->status) }}</dd>
                </dl>

                <div class="border-t border-dashed border-gray-300 pt-3 space-y-2">
                    @foreach ($pesanan->detailPesanans as $detail)
                        <div class="flex justify-between gap-3">
                            <div>
                                <p class="font-medium text-gray-900">
                                    {{ $detail->menu->nama_menu }}
                                    @if ($detail->menu->ukuran === 'large')
                                        <span class="text-xs text-gray-500">(Large)</span>
                                    @endif
                                </p>
                                <p class="text-xs text-gray-500">
                                    {{ $detail->jumlah_porsi }} x Rp{{ number_format($detail->harga, 0, ',', '.') }}
                                </p>
                            </div>
                            <p class="font-medium text-gray-900 whitespace-nowrap">
                                Rp{{ number_format($detail->jumlah_porsi * $detail->harga, 0, ',', '.') }}
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-dashed border-gray-300 pt-3 space-y-1.5">
                    <div class="flex justify-between text-gray-600">
                        <span>Subtotal</span>
                        <span>Rp{{ number_format($pesanan->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if ((float) $pesanan->diskon > 0)
                        <div class="flex justify-between text-gray-600">
                            <span>Diskon</span>
                            <span>-Rp{{ number_format($pesanan->diskon, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-gray-600">
                        <span>Service (5%)</span>
                        <span>Rp{{ number_format($pesanan->servis_charge, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Pajak (10%)</span>
                        <span>Rp{{ number_format($pesanan->pajak, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-bold text-gray-900">
                        <span>Total</span>
                        <span>Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="px-5 py-4 border-t border-gray-100 flex justify-end">
                <button type="button" wire:click="tutupStruk"
                    class="px-4 py-2 text-sm font-medium text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif
