<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $name = trim($request->validated('name'));

        Category::create([
            'name' => $name,
            'slug' => Str::slug($name) ?: Str::random(8),
            'sort_order' => (int) ($request->validated('sort_order') ?? 0),
        ]);

        return redirect()
            ->route('menus.index')
            ->with('success', "Kategori \"{$name}\" berhasil ditambahkan.");
    }

    public function update(StoreCategoryRequest $request, Category $category): RedirectResponse
    {
        $name = trim($request->validated('name'));

        $category->update([
            'name' => $name,
            'slug' => Str::slug($name) ?: $category->slug,
            'sort_order' => (int) ($request->validated('sort_order') ?? $category->sort_order),
        ]);

        return redirect()
            ->route('menus.index')
            ->with('success', "Kategori \"{$name}\" diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->menus()->exists()) {
            return redirect()
                ->route('menus.index')
                ->with('error', "Kategori \"{$category->name}\" masih dipakai oleh menu aktif.");
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('menus.index')
            ->with('success', "Kategori \"{$name}\" dihapus.");
    }
}
