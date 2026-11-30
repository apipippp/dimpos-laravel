@extends('layouts.app', ['active' => 'backup'])
@section('title', 'Backup Database')

@section('content')
<div class="grid2">
    <div class="card">
        <h3>Unduh Cadangan Database (.sql)</h3>
        <p class="muted">
            Berisi seluruh data pengguna, pengaturan toko, kategori, menu, transaksi, dan detail item.
            Simpan ke folder PC atau flashdisk secara berkala setiap tutup operasional toko.
        </p>
        <dl class="backup-meta">
            <dt>Database</dt>
            <dd>{{ strtoupper($driver) }}</dd>
            <dt>Backup terakhir</dt>
            <dd>{{ $lastBackup ? \Illuminate\Support\Carbon::parse($lastBackup)->format('d/m/Y H:i') : 'Belum pernah' }}</dd>
        </dl>

        <form method="post" action="{{ route('backup.download') }}">
            @csrf
            <button type="submit" class="btn btn-accent btn-lg">Unduh backup .sql</button>
        </form>

        <p class="muted small restore-help">
            <b>Cara memulihkan (MySQL):</b> buka phpMyAdmin → pilih database <code>dimpos</code> → tab <b>Import</b> → pilih berkas <code>.sql</code>.<br>
            <b>Cara memulihkan (SQLite):</b> jalankan <code>sqlite3 database/database.sqlite &lt; dimpos_backup_xxx.sql</code>.
        </p>
    </div>

    <div class="card">
        <h3>Statistik Isi Database</h3>
        <table class="table compact">
            <thead>
                <tr><th>Tabel</th><th class="num">Jumlah Baris</th></tr>
            </thead>
            <tbody>
                @foreach ($counts as $table => $count)
                    <tr>
                        <td>{{ $labels[$table] ?? $table }} <small class="muted">({{ $table }})</small></td>
                        <td class="num"><b>{{ number_format($count, 0, ',', '.') }}</b> baris</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
