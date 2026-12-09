<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('hotels')->orderBy('name')->get(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', "Категорію «{$category->name}» додано.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', "Категорію «{$category->name}» оновлено.");
    }

    /** Категорію, що містить готелі, видалити не можна (обмеження цілісності). */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->hotels()->exists()) {
            return back()->with('error', "Категорія «{$category->name}» містить готелі — спочатку перенесіть їх до іншої категорії.");
        }

        $category->delete();

        return back()->with('success', "Категорію «{$category->name}» видалено.");
    }
}
