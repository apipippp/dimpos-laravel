@extends('layouts.app', ['active' => 'pos'])
@section('title', 'Kasir (Takeaway)')

@section('content')
@php
    $menuJson = $menus->map(fn ($m) => [
        'id' => $m->id,
        'name' => $m->name,
        'price' => $m->price,
    ])->values();
@endphp

<div class="pos">
    <section class="pos-menu">
        <div class="pos-filter">
            <div class="search">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input id="q" placeholder="Cari menu dimsum, gorengan, minuman…" autocomplete="off">
            </div>
            <div class="chips" id="cats">
                <button class="chip active" type="button" data-cat="">Semua</button>
                @foreach ($categories as $cat)
                    <button class="chip" type="button" data-cat="{{ $cat->id }}">{{ $cat->name }}</button>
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
                <p class="muted">
                    Belum ada menu.
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('menus.index', ['new' => 1]) }}">Tambah menu sekarang</a>
                    @endif
                </p>
            @endforelse
        </div>
    </section>

    <section class="pos-order card" id="order">
        <div class="seg">
            <button type="button" class="active">Takeaway (Tanpa Dine-in)</button>
        </div>

        <div class="fields">
            <div class="row2">
                <label>Nama pelanggan
                    <input id="f_name" placeholder="opsional">
                </label>
                <label>No. HP / WA
                    <input id="f_phone" inputmode="tel" placeholder="08… (opsional)">
                </label>
            </div>
            <label>Jadwal ambil (opsional — kosongkan jika ambil langsung)
                <input id="f_pickup" type="datetime-local">
            </label>
        </div>

        <div class="cart" id="cart">
            <p class="empty">Klik menu untuk menambahkan pesanan Takeaway.</p>
        </div>

        <div class="totals">
            <div><span>Subtotal</span><b id="tSub">Rp 0</b></div>
            <div class="grand"><span>Total</span><b id="tTotal">Rp 0</b></div>
        </div>

        <div class="pay">
            <div class="row2">
                <label>Uang diterima (Cash)
                    <input id="f_paid" type="number" min="0" step="500" inputmode="numeric" placeholder="0">
                </label>
                <div class="ongkir-box">
                    <small>Kembalian</small>
                    <b id="changeLbl">Rp 0</b>
                </div>
            </div>
            <div class="quick" id="quick"></div>
        </div>

        <label class="note-lbl">Catatan
            <input id="f_note" placeholder="mis. saus dipisah, pedas">
        </label>

        <div class="actions">
            <button class="btn btn-ghost" id="btnReset" type="button">Reset</button>
            <button class="btn btn-accent btn-lg" id="btnPay" type="button" disabled>Bayar &amp; Print</button>
        </div>
    </section>
</div>

<a href="#order" class="cart-fab" id="fab" hidden>
    <span id="fabN">0 item</span>
    <b id="fabT">Rp 0</b>
</a>
@endsection

@push('scripts')
<script>
window.DIMPOS = {
    menus: @json($menuJson),
    orderUrl: @json(route('pos.orders.store')),
    csrf: @json(csrf_token())
};
</script>
<script src="{{ asset('js/pos.js') }}"></script>
@endpush
