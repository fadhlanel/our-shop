<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());
        $this->activity->log(
            $request->user(),
            'category.created',
            "menambahkan kategori {$category->name}",
            'Kategori Produk • Kategori baru ditambahkan',
            $category,
        );

        return back()->with('success', "Kategori {$category->name} berhasil ditambahkan.");
    }
}
