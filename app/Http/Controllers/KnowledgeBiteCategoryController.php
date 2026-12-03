<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBite;
use App\Models\KnowledgeBiteCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KnowledgeBiteCategoryController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('knowledge_bite_categories', 'name')]]);
        $name = trim($data['name']);
        $slug = Str::slug($name);
        if ($slug === '' || KnowledgeBiteCategory::where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => 'Choose a distinct category name.'])->withInput();
        }
        KnowledgeBiteCategory::create([
            'name' => $name, 'slug' => $slug,
            'display_order' => (int) KnowledgeBiteCategory::max('display_order') + 1,
        ]);
        return back()->with('success', 'Knowledge Bite category created.');
    }

    public function update(Request $request, KnowledgeBiteCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('knowledge_bite_categories', 'name')->ignore($category->id)],
        ]);
        $name = trim($data['name']);
        $slug = Str::slug($name);
        if ($slug === '' || KnowledgeBiteCategory::where('slug', $slug)->whereKeyNot($category->id)->exists()) {
            return back()->withErrors(['name' => 'Choose a distinct category name.']);
        }
        DB::transaction(function () use ($category, $name, $slug) {
            KnowledgeBite::where('category', $category->name)->update(['category' => $name]);
            $category->update(['name' => $name, 'slug' => $slug]);
        });
        return back()->with('success', 'Category renamed and linked documents updated.');
    }

    public function destroy(KnowledgeBiteCategory $category)
    {
        if (KnowledgeBite::where('category', $category->name)->exists()) {
            return back()->withErrors(['category' => 'Move or delete documents before deleting this category.']);
        }
        $category->delete();
        return back()->with('success', 'Empty category deleted.');
    }
}
