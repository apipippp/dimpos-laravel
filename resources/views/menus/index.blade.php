@extends('layouts.app', ['active' => 'menus'])
@section('title', 'Menu & Kategori')

@section('content')
<div class="mobile-action-row">
    <button type="button" class="btn btn-ghost btn-sm" data-open-sheet="cat-open">Kelola Kategori ({{ $categories->count() }})</button>
    <a class="btn btn-accent btn-sm" href="{{ route('menus.index', ['new' => 1]) }}">+ Tambah Menu</a>
</div>

<div class="card card-gap cat-card">
    <div class="sheet-head mobile-only">
        <b>Kelola Kategori ({{ $categories->count() }})</b>
        <button type="button" class="sheet-close" data-close-sheet="cat-open" aria-label="Tutup">&times;</button>
    </div>
    <div class="toolbar cat-head">
        <h3>Kategori ({{ $categories->count() }})</h3>
        <form method="post" action="{{ route('categories.store') }}" class="inline-form">
            @csrf
            <input name="name" aria-label="Nama kategori baru" placeholder="Nama kategori baru…" required maxlength="60">
            <button class="btn btn-primary btn-sm" type="submit">+ Tambah Kategori</button>
        </form>
    </div>
    <div class="cat-strip flush">
        @foreach ($categories as $cat)
            <span class="cat-pill">
                {{ $cat->name }}
                <small class="muted">({{ $cat->menus_count }})</small>
                <details class="cat-edit">
                    <summary title="Ubah nama kategori" aria-label="Ubah kategori {{ $cat->name }}">✎</summary>
                    <form method="post" action="{{ route('categories.update', $cat) }}" class="inline-form">
                        @csrf
                        @method('PUT')
                        <input name="name" value="{{ $cat->name }}" aria-label="Nama baru kategori {{ $cat->name }}" required maxlength="60">
                        <button type="submit" class="btn btn-primary btn-sm">OK</button>
                    </form>
                </details>
                @if ($cat->menus_count === 0)
                    <form method="post" action="{{ route('categories.destroy', $cat) }}" data-confirm="Hapus kategori {{ $cat->name }}?" data-confirm-title="Hapus Kategori">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="cat-del" title="Hapus kategori" aria-label="Hapus kategori {{ $cat->name }}">&times;</button>
                    </form>
                @endif
            </span>
        @endforeach
    </div>
</div>

<div class="toolbar">
    <span class="muted">
        {{ $menus->count() }} menu · {{ $menus->where('is_available', false)->count() }} habis
    </span>
    <a class="btn btn-accent" href="{{ route('menus.index', ['new' => 1]) }}">+ Tambah Menu</a>
</div>

@if ($showForm)
    <div class="modal-wrap" role="dialog" aria-modal="true" aria-labelledby="menuFormTitle">
        <a class="modal-bg" href="{{ route('menus.index') }}" aria-label="Tutup" tabindex="-1"></a>
        <form
            class="card modal"
            method="post"
            action="{{ $editingMenu ? route('menus.update', $editingMenu) : route('menus.store') }}"
            enctype="multipart/form-data"
        >
            @csrf
            @if ($editingMenu)
                @method('PUT')
            @endif
            <h3 id="menuFormTitle">{{ $editingMenu ? 'Ubah Menu' : 'Tambah Menu Baru' }}</h3>

            <label>Nama menu
                <input name="name" value="{{ old('name', $editingMenu?->name) }}" required autofocus>
            </label>

            <div class="row2">
                <label>Kategori
                    <select name="category_id" required>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $editingMenu?->category_id) == $cat->id)>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Harga (Rp)
                    <input name="price" type="number" min="0" step="500" value="{{ old('price', $editingMenu?->price) }}" required>
                </label>
            </div>

            <label>Deskripsi singkat
                <input name="description" value="{{ old('description', $editingMenu?->description) }}" placeholder="mis. isi 4, saus mentai">
            </label>

            <label>Gambar (JPG/PNG/WEBP, maks 2 MB)
                <input type="file" name="image" accept="image/*">
            </label>

            @if ($editingMenu?->image_url)
                <div class="img-prev">
                    <img src="{{ $editingMenu->image_url }}" alt="{{ $editingMenu->name }}">
                    <label class="check"><input type="checkbox" name="remove_image" value="1"> Hapus gambar</label>
                </div>
            @endif

            <label class="check">
                <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $editingMenu ? $editingMenu->is_available : true))>
                Stok tersedia
            </label>

            <div class="actions">
                <a class="btn btn-ghost" href="{{ route('menus.index') }}">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan</button>
            </div>
        </form>
    </div>
@endif

<div class="menu-admin">
    @foreach ($menus as $menu)
        <div class="card mcard{{ $menu->is_available ? '' : ' off' }}">
            <div class="thumb">
                @if ($menu->image_url)
                    <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" loading="lazy">
                @else
                    <span>{{ \App\Support\Format::initials($menu->name) }}</span>
                @endif
            </div>
            <div class="body">
                <small class="muted">{{ $menu->category?->name ?? 'Tanpa Kategori' }}</small>
                <b>{{ $menu->name }}</b>
                @if ($menu->description)
                    <small class="muted">{{ $menu->description }}</small>
                @endif
                <span class="price">{{ \App\Support\Format::rupiah($menu->price) }}</span>
            </div>
            <div class="ops">
                <form method="post" action="{{ route('menus.toggle', $menu) }}">
                    @csrf
                    @method('PATCH')
                    <button class="pill {{ $menu->is_available ? 'pill-ok' : 'pill-off' }}" type="submit" title="Klik untuk tandai {{ $menu->is_available ? 'habis' : 'tersedia' }}">
                        {{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                    </button>
                </form>
                <a class="btn btn-ghost btn-sm" href="{{ route('menus.index', ['edit' => $menu->id]) }}">Ubah</a>
                <form method="post" action="{{ route('menus.destroy', $menu) }}" data-confirm="Hapus menu {{ $menu->name }}?" data-confirm-title="Hapus Menu">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-ghost btn-sm danger" type="submit">Hapus</button>
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection
