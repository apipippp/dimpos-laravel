@extends('layouts.app', ['active' => 'pos'])
@section('title', 'Kasir')

@section('content')
@php
    $menuJson = $menus->map(fn ($m) => [
        'id' => $m->id,
        'name' => $m->name,
        'price' => $m->price,
    ])->values();
@endphp

<div class="mobile-pos-bar">
    <button type="button" class="btn btn-ghost btn-sm" data-open-sheet="drafts-open">
        Multi-Order <span class="badge-pill" id="mobileDraftCount">{{ $drafts->count() }}</span>
    </button>
    <button type="button" class="btn btn-primary btn-sm" data-open-sheet="order-open">
        Checkout (<span id="mobileCartCount">0</span>)
    </button>
</div>

<div class="draft-bar" id="draftBar">
    <div class="sheet-head mobile-only">
        <b>Antrean Multi-Order</b>
        <button type="button" class="sheet-close" data-close-sheet="drafts-open" aria-label="Tutup">&times;</button>
    </div>
    <span class="draft-bar-title" id="draftBarTitle">Multi-Order</span>
    <button type="button" class="draft-tab active" id="btnNewDraft" aria-pressed="true">+ Pesanan baru</button>
    <div class="draft-tabs" id="draftTabs" role="group" aria-labelledby="draftBarTitle"></div>
</div>

<div class="pos">
    <section class="pos-menu">
        <div class="pos-filter">
            <div class="search">
                <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input id="q" type="search" aria-label="Cari menu" placeholder="Cari menu…" autocomplete="off">
            </div>
            <div class="chips" id="cats">
                <button class="chip active" type="button" data-cat="" aria-pressed="true">Semua</button>
                @foreach ($categories as $cat)
                    <button class="chip" type="button" data-cat="{{ $cat->id }}" aria-pressed="false">{{ $cat->name }}</button>
                @endforeach
            </div>
        </div>

        <div class="menu-grid" id="grid">
            @forelse ($menus as $menu)
                <button
                    type="button"
                    class="menu-card{{ $menu->is_available ? '' : ' soldout' }}"
                    data-id="{{ $menu->id }}"
                    data-name="{{ mb_strtolower($menu->name) }}"
                    data-cat="{{ $menu->category_id }}"
                    {{ $menu->is_available ? '' : 'disabled' }}
                >
                    <div class="thumb">
                        @if ($menu->image_url)
                            <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" loading="lazy">
                        @else
                            <span>{{ \App\Support\Format::initials($menu->name) }}</span>
                        @endif
                        @if (! $menu->is_available)
                            <em>Habis</em>
                        @endif
                    </div>
                    <div class="info">
                        <b>{{ $menu->name }}</b>
                        <span>{{ \App\Support\Format::rupiah($menu->price) }}</span>
                    </div>
                    <i class="qty-badge" hidden>0</i>
                </button>
            @empty
                <p class="muted menu-empty">
                    Belum ada menu.
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('menus.index', ['new' => 1]) }}">Tambah menu sekarang</a>
                    @endif
                </p>
            @endforelse
            @if ($menus->isNotEmpty())
                <p class="muted menu-empty" id="noMatch" hidden>Tidak ada menu yang cocok.</p>
            @endif
        </div>
    </section>

    <section class="pos-order card" id="order">
        <div class="sheet-head mobile-only">
            <b>Ringkasan Pesanan</b>
            <button type="button" class="sheet-close" data-close-sheet="order-open" aria-label="Tutup">&times;</button>
        </div>
        <div class="seg" id="types" role="group" aria-label="Tipe pesanan">
            <button type="button" class="active" data-type="takeaway" aria-pressed="true">Takeaway</button>
            <button type="button" data-type="delivery" aria-pressed="false">Delivery</button>
        </div>

        <div class="fields">
            <div class="row2">
                <label>Nama pelanggan
                    <input id="f_name" placeholder="mis. Ibu Sari / Order WA">
                </label>
                <label>No. HP / WA
                    <input id="f_phone" inputmode="tel" placeholder="08…">
                </label>
            </div>

            <div data-show="takeaway">
                <label>Jadwal ambil <span class="muted">(kosongkan jika langsung)</span>
                    <input id="f_pickup" type="datetime-local">
                </label>
            </div>

            <div data-show="delivery" hidden>
                <label>Alamat pengiriman
                    <input id="f_address" placeholder="Jalan, RT/RW, patokan rumah">
                </label>
                <div class="row2 delivery-extra">
                    <label>Jarak (km)
                        <input id="f_km" type="number" min="0" step="0.1" value="0">
                    </label>
                    <div class="ongkir-box">
                        <small>Ongkir</small>
                        <b id="ongkirLbl" aria-live="polite">Gratis</b>
                        <small class="muted">
                            Gratis ≤ {{ $settings->get('ongkir_free_km', '2') }} km ·
                            {{ \App\Support\Format::rupiah((int) $settings->get('ongkir_rate', '2000')) }}/km
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <div class="cart" id="cart" aria-label="Keranjang">
            <p class="empty">Klik menu untuk menambahkan pesanan.</p>
        </div>

        <div class="totals">
            <div><span>Subtotal</span><b id="tSub">Rp 0</b></div>
            <div data-show="delivery" hidden><span>Ongkir</span><b id="tShip">Gratis</b></div>
            <div class="grand"><span>Total</span><b id="tTotal" aria-live="polite">Rp 0</b></div>
        </div>

        <div class="pay">
            <div class="seg seg-sm" id="pays" role="group" aria-label="Metode bayar">
                <button type="button" class="active" data-pay="cash" aria-pressed="true">Cash</button>
                <button type="button" data-pay="qris" aria-pressed="false">QRIS</button>
                <button type="button" data-pay="transfer" aria-pressed="false">Transfer</button>
            </div>

            <div data-pay-show="cash">
                <div class="row2">
                    <label>Uang diterima
                        <input id="f_paid" type="number" min="0" step="500" inputmode="numeric" placeholder="0">
                    </label>
                    <div class="ongkir-box">
                        <small>Kembalian</small>
                        <b id="changeLbl" aria-live="polite">Rp 0</b>
                    </div>
                </div>
                <div class="quick" id="quick" role="group" aria-label="Nominal cepat"></div>
            </div>

            <div data-pay-show="qris" hidden class="pay-info">
                @if ($qrisUrl)
                    <img src="{{ $qrisUrl }}" class="qris" alt="QRIS Statis">
                @else
                    <p class="muted small">
                        Gambar QRIS statis belum diunggah
                        @if (auth()->user()->isAdmin())
                            — atur di <a href="{{ route('settings.index') }}">Pengaturan</a>
                        @endif.
                    </p>
                @endif
                <p class="small">Pastikan pembayaran QRIS sudah masuk sebelum menekan Bayar &amp; Print.</p>
            </div>

            <div data-pay-show="transfer" hidden class="pay-info">
                <pre class="bank">{{ $settings->get('bank_info', 'Belum ada info rekening') }}</pre>
                <p class="small">Cek bukti/mutasi transfer sebelum menekan Bayar &amp; Print.</p>
            </div>
        </div>

        <label>Catatan
            <input id="f_note" placeholder="mis. saus dipisah, pedas">
        </label>

        <div class="actions">
            <button class="btn btn-ghost" id="btnReset" type="button">Reset</button>
            <button class="btn btn-primary" id="btnDraft" type="button" disabled>Simpan Draft</button>
            <button class="btn btn-accent btn-lg" id="btnPay" type="button" disabled>Bayar &amp; Print</button>
        </div>
    </section>
</div>

<button type="button" class="cart-fab" id="fab" data-open-sheet="order-open" hidden>
    <span id="fabN">0 item</span>
    <b id="fabT">Rp 0</b>
</button>
@endsection

@push('scripts')
<script>
window.DIMPOS = {
    menus: @json($menuJson),
    drafts: @json($drafts),
    freeKm: {{ (float) $settings->get('ongkir_free_km', '2') }},
    rate: {{ (int) $settings->get('ongkir_rate', '2000') }},
    orderUrl: @json(route('pos.orders.store')),
    draftUrl: @json(route('pos.drafts.save')),
    draftDeleteBase: @json(url('/pos/drafts')),
    csrf: @json(csrf_token())
};
</script>
<script src="{{ asset('js/pos.js') }}?v={{ filemtime(public_path('js/pos.js')) }}"></script>
@endpush
