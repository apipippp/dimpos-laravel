@extends('layouts.app', ['active' => 'settings'])
@section('title', 'Pengaturan')

@section('content')
<div class="grid2 settings">
    <form class="card stack" method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <h3>Identitas Toko &amp; Struk</h3>
        <div class="row2">
            <label>Nama toko
                <input name="store_name" value="{{ old('store_name', $settings->get('store_name', 'Cemil.Land')) }}" required>
            </label>
            <label>Tagline
                <input name="store_tagline" value="{{ old('store_tagline', $settings->get('store_tagline')) }}">
            </label>
        </div>

        <label>Alamat
            <textarea name="store_address" rows="2">{{ old('store_address', $settings->get('store_address')) }}</textarea>
        </label>

        <div class="row2">
            <label>No. HP / WA
                <input name="store_phone" value="{{ old('store_phone', $settings->get('store_phone')) }}">
            </label>
            <label>Instagram
                <input name="store_instagram" value="{{ old('store_instagram', $settings->get('store_instagram')) }}">
            </label>
        </div>

        <div class="row2">
            <label>Lebar kertas struk
                <select name="receipt_width">
                    <option value="58" @selected($settings->get('receipt_width', '58') === '58')>58 mm</option>
                    <option value="80" @selected($settings->get('receipt_width') === '80')>80 mm</option>
                </select>
            </label>
            <label>Pesan kaki struk
                <input name="receipt_footer" value="{{ old('receipt_footer', $settings->get('receipt_footer')) }}">
            </label>
        </div>

        <h3>Printer Thermal ESC/POS</h3>
        <div class="row2">
            <label>Mode cetak
                <select name="printer_driver">
                    <option value="browser" @selected($settings->get('printer_driver', 'browser') === 'browser')>Browser Print (Dialog/Kiosk)</option>
                    <option value="windows" @selected($settings->get('printer_driver') === 'windows')>ESC/POS Windows Shared Printer</option>
                    <option value="network" @selected($settings->get('printer_driver') === 'network')>ESC/POS Network (IP:Port)</option>
                </select>
            </label>
            <label>Nama Share / IP:Port Printer
                <input name="printer_target" value="{{ old('printer_target', $settings->get('printer_target', 'POS-58')) }}" placeholder="mis. POS-58 atau 192.168.1.50:9100">
            </label>
        </div>

        <h3>Aturan Ongkir Delivery</h3>
        <div class="row2">
            <label>Gratis ongkir sampai (km)
                <input name="ongkir_free_km" type="number" step="0.1" min="0" value="{{ old('ongkir_free_km', $settings->get('ongkir_free_km', '2')) }}">
            </label>
            <label>Tarif per km di atasnya (Rp)
                <input name="ongkir_rate" type="number" step="500" min="0" value="{{ old('ongkir_rate', $settings->get('ongkir_rate', '2000')) }}">
            </label>
        </div>
        <p class="muted small">
            Simulasi saat ini: jarak 4,3 km → ongkir = <b>{{ \App\Support\Format::rupiah($sampleOngkir) }}</b> (kelebihan jarak dibulatkan ke atas per km).
        </p>

        <h3>Pembayaran (QRIS &amp; Transfer)</h3>
        <label>Info rekening transfer
            <textarea name="bank_info" rows="3">{{ old('bank_info', $settings->get('bank_info')) }}</textarea>
        </label>
        <label>Gambar QRIS statis (JPG/PNG/WEBP, maks 2 MB)
            <input type="file" name="qris_image" accept="image/*">
        </label>
        @if ($qrisUrl)
            <div class="img-prev">
                <img src="{{ $qrisUrl }}" alt="QRIS">
                <label class="check"><input type="checkbox" name="remove_qris" value="1"> Hapus QRIS</label>
            </div>
        @endif

        <div class="actions">
            <button class="btn btn-primary" type="submit">Simpan Pengaturan</button>
        </div>
    </form>

    <div class="stack">
        <div class="card">
            <h3>Pengguna Sistem</h3>
            <div class="table-scroll">
            <table class="table compact">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Peran</th>
                        <th><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td>
                                <b>{{ $u->name }}</b>
                                <small class="muted d-block">{{ '@' . $u->username }}</small>
                            </td>
                            <td>
                                <span class="tag tag-{{ $u->role }}">{{ ucfirst($u->role) }}</span>
                            </td>
                            <td class="num">
                                <details class="pw">
                                    <summary class="btn btn-ghost btn-sm">Ganti password</summary>
                                    <form method="post" action="{{ route('settings.users.password', $u) }}" class="inline-form">
                                        @csrf
                                        @method('PATCH')
                                        <input type="password" name="password" minlength="6" placeholder="Password baru" required>
                                        <button class="btn btn-primary btn-sm" type="submit">OK</button>
                                    </form>
                                </details>
                                @if ($u->id !== auth()->id())
                                    <form method="post" action="{{ route('settings.users.destroy', $u) }}" class="inline" data-confirm="Hapus pengguna {{ '@' . $u->username }}?" data-confirm-title="Hapus Pengguna">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-ghost btn-sm danger" type="submit">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </div>

        <form class="card stack" method="post" action="{{ route('settings.users.store') }}">
            @csrf
            <h3>Tambah Pengguna</h3>
            <div class="row2">
                <label>Nama
                    <input name="name" required>
                </label>
                <label>Peran
                    <select name="role">
                        <option value="kasir">Kasir</option>
                        <option value="admin">Admin</option>
                    </select>
                </label>
            </div>
            <div class="row2">
                <label>Username
                    <input name="username" required pattern="[a-z0-9_.]{3,30}" placeholder="huruf kecil/angka">
                </label>
                <label>Password
                    <input name="password" type="password" minlength="6" required>
                </label>
            </div>
            <p class="muted small">Kasir: akses Kasir, Log &amp; Antrean, Laporan Harian. Admin: akses penuh termasuk Menu, Pengaturan, dan Backup.</p>
            <div class="actions">
                <button class="btn btn-primary" type="submit">Tambah Pengguna</button>
            </div>
        </form>
    </div>
</div>
@endsection
