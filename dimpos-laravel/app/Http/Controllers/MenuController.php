<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->withCount('menus')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $menus = Menu::query()
            ->with('category')
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $editingMenu = $request->filled('edit')
            ? Menu::query()->find((int) $request->query('edit'))
            : null;

        return view('menus.index', [
            'categories' => $categories,
            'menus' => $menus,
            'editingMenu' => $editingMenu,
            'showForm' => $editingMenu !== null || $request->boolean('new'),
        ]);
    }

    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('menus', 'public')
            : null;

        $menu = Menu::create([
            'category_id' => $data['category_id'],
            'name' => trim($data['name']),
            'price' => (int) $data['price'],
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'image' => $imagePath,
            'is_available' => $request->boolean('is_available', true),
        ]);

        return redirect()
            ->route('menus.index')
            ->with('success', "Menu \"{$menu->name}\" berhasil ditambahkan.");
    }

    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = $menu->image;

        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('menus', 'public');
        } elseif ($request->boolean('remove_image') && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        $menu->update([
            'category_id' => $data['category_id'],
            'name' => trim($data['name']),
            'price' => (int) $data['price'],
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'image' => $imagePath,
            'is_available' => $request->boolean('is_available'),
        ]);

        return redirect()
            ->route('menus.index')
            ->with('success', "Menu \"{$menu->name}\" berhasil diperbarui.");
    }

    public function toggle(Menu $menu): RedirectResponse
    {
        $menu->update(['is_available' => ! $menu->is_available]);

        return redirect()
            ->route('menus.index')
            ->with('success', 'Status stok "' . $menu->name . '" diperbarui.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $name = $menu->name;
        if ($menu->image) {
            Storage::disk('public')->delete($menu->image);
        }
        $menu->delete();

        return redirect()
            ->route('menus.index')
            ->with('success', "Menu \"{$name}\" dihapus. Riwayat transaksi tetap tersimpan.");
    }
}
