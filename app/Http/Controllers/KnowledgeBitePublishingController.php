<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeBite;
use App\Models\KnowledgeBiteCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class KnowledgeBitePublishingController extends Controller
{
    private function disk(): string
    {
        return config('filesystems.knowledge_bites_disk', 'public');
    }

    public function publicIndex()
    {
        $publishedBites = KnowledgeBite::where('is_published', true)
            ->orderByDesc('is_featured')->orderByDesc('featured_at')
            ->orderByDesc('published_at')->orderByDesc('id')->get();
        $managedCategories = KnowledgeBiteCategory::orderBy('display_order')->orderBy('name')->get();
        return view('knowledge_bite', compact('publishedBites', 'managedCategories'));
    }

    public function adminIndex()
    {
        $bites = KnowledgeBite::orderByDesc('created_at')->orderByDesc('id')->paginate(20);
        $categories = KnowledgeBiteCategory::orderBy('display_order')->orderBy('name')->get();
        return view('admin.knowledge_bites', compact('bites', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::exists('knowledge_bite_categories', 'name')],
            'description' => ['required', 'string', 'max:4000'],
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'cover' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'publish' => ['nullable', 'boolean'],
        ]);
        $disk = $this->disk();
        $pdf = null;
        $cover = null;
        try {
            $pdf = $request->file('pdf')->store('knowledge-bites/pdfs', $disk);
            $cover = $request->file('cover')->store('knowledge-bites/covers', $disk);
            $published = $request->boolean('publish');
            KnowledgeBite::create([
                'title' => $validated['title'],
                'category' => $validated['category'],
                'description' => $validated['description'],
                'pdf_path' => $pdf,
                'cover_path' => $cover,
                'is_published' => $published,
                'published_at' => $published ? now() : null,
            ]);
        } catch (\Throwable $e) {
            if ($pdf) Storage::disk($disk)->delete($pdf);
            if ($cover) Storage::disk($disk)->delete($cover);
            throw $e;
        }
        return redirect()->route('admin.knowledge-bites.index')->with('success', 'Knowledge Bite saved successfully.');
    }

    public function update(Request $request, KnowledgeBite $bite)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::exists('knowledge_bite_categories', 'name')],
            'description' => ['required', 'string', 'max:4000'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'cover' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ]);
        $disk = $this->disk();
        $newPaths = [];
        $oldPaths = [];
        try {
            if ($request->hasFile('pdf')) {
                $data['pdf_path'] = $request->file('pdf')->store('knowledge-bites/pdfs', $disk);
                $newPaths[] = $data['pdf_path'];
                $oldPaths[] = $bite->pdf_path;
            }
            if ($request->hasFile('cover')) {
                $data['cover_path'] = $request->file('cover')->store('knowledge-bites/covers', $disk);
                $newPaths[] = $data['cover_path'];
                $oldPaths[] = $bite->cover_path;
            }
            unset($data['pdf'], $data['cover']);
            $bite->update($data);
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($newPaths);
            throw $e;
        }
        Storage::disk($disk)->delete(array_filter($oldPaths));
        return back()->with('success', 'Knowledge Bite updated.');
    }

    public function setStatus(Request $request, KnowledgeBite $bite)
    {
        $validated = $request->validate(['publish' => ['required', 'boolean']]);
        $publish = (bool) $validated['publish'];
        $bite->forceFill([
            'is_published' => $publish,
            'published_at' => $publish ? now() : null,
            'is_featured' => $publish ? (bool) $bite->is_featured : false,
            'featured_at' => $publish ? $bite->featured_at : null,
        ])->save();
        return back()->with('success', $publish ? 'Knowledge Bite published.' : 'Knowledge Bite unpublished.');
    }

    public function setFeatured(Request $request, KnowledgeBite $bite)
    {
        $data = $request->validate(['featured' => ['required', 'boolean']]);
        $featured = (bool) $data['featured'];

        if ($featured && ! $bite->is_published) {
            return back()->withErrors(['featured' => 'Publish this document before featuring it.']);
        }

        $bite->forceFill([
            'is_featured' => $featured,
            'featured_at' => $featured ? now() : null,
        ])->save();

        return back()->with('success', $featured
            ? 'Knowledge Bite featured at the top of the managed library.'
            : 'Knowledge Bite removed from the featured section.');
    }

    public function destroy(KnowledgeBite $bite)
    {
        $paths = [$bite->pdf_path, $bite->cover_path];
        $bite->delete();
        Storage::disk($this->disk())->delete(array_filter($paths));
        return back()->with('success', 'Knowledge Bite deleted.');
    }

    public function cover(KnowledgeBite $bite)
    {
        abort_unless($bite->is_published, 404);
        abort_unless(Storage::disk($this->disk())->exists($bite->cover_path), 404);
        return Storage::disk($this->disk())->response($bite->cover_path);
    }

    public function read(KnowledgeBite $bite)
    {
        abort_unless($bite->is_published, 404);
        abort_unless(Storage::disk($this->disk())->exists($bite->pdf_path), 404);
        return Storage::disk($this->disk())->response($bite->pdf_path, null, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline']);
    }

    public function download(KnowledgeBite $bite)
    {
        abort_unless($bite->is_published, 404);
        abort_unless(Storage::disk($this->disk())->exists($bite->pdf_path), 404);
        return Storage::disk($this->disk())->download($bite->pdf_path, 'WASMaN-Knowledge-Bite-'.$bite->id.'.pdf');
    }
}
