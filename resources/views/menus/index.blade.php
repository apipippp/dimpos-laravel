@extends('layouts.app', ['active' => 'menus'])
@section('title', 'Manajemen Menu & Kategori')

@section('content')
<div class="card" style="margin-bottom:16px">
    <div class="toolbar" style="margin-bottom:10px">
        <h3 style="margin:0">Kategori Produk ({{ $categories->count() }})</h3>
        <form method="post" action="{{ route('categories.store') }}" class="inline-form" style="margin:0">
            @csrf
            <input name="name" placeholder="Nama kategori baru…" required maxlength="60" style="width:200px">
            <button class="btn btn-primary btn-sm" type="submit">+ Tambah Kategori</button>
        </form>
    </div>
    <div class="cat-strip" style="margin-bottom:0">
        @foreach ($categories as $cat)
            <span class="cat-pill">
                {{ $cat->name }}
                <small class="muted">({{ $cat->menus_count }})</small>
                @if ($cat->menus_count === 0)
                    <form method="post" action="{{ route('categories.destroy', $cat) }}" onsubmit="return confirm('Hapus kategori {{ addslashes($cat->name) }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" title="Hapus kategori">&times;</button>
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
    <div class="modal-wrap">
        <a class="modal-bg" href="{{ route('menus.index') }}"></a>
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
            <h3>{{ $editingMenu ? 'Ubah Menu' : 'Tambah Menu Baru' }}</h3>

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
                    <button class="pill {{ $menu->is_available ? 'pill-ok' : 'pill-off' }}" type="submit" title="Klik untuk ubah stok">
                        {{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                    </button>
                </form>
                <a class="btn btn-ghost btn-sm" href="{{ route('menus.index', ['edit' => $menu->id]) }}">Ubah</a>
                <form method="post" action="{{ route('menus.destroy', $menu) }}" onsubmit="return confirm('Hapus menu {{ addslashes($menu->name) }}?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-ghost btn-sm danger" type="submit">Hapus</button>
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection
