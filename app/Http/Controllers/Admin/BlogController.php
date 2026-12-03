<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesImageUploads;
use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Services\LegalContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Super Admin: blog management (website /blog and /blog/{slug}). */
class BlogController extends Controller
{
    use HandlesImageUploads;

    public function index(Request $request)
    {
        $blogs = Blog::notDeleted()
            ->when($request->filled('search'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')->orWhere('category', 'like', '%' . $request->search . '%');
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('is_published', (int) $request->status))
            ->orderByDesc('blog_id')
            ->paginate(20)->withQueryString();

        return view('admin.blogs.index', compact('blogs'));
    }

    public function create()
    {
        return view('admin.blogs.form', [
            'blog' => new Blog(['is_published' => 0]),
            'categories' => $this->categories(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['featured_image'] = $this->storeImage($request->file('featured_image'), Blog::UPLOAD_DIR);

        $blog = Blog::create($data + ['created_by' => Auth::id(), 'strIP' => $request->ip()]);

        return redirect()->route('blogs.index')->with('success', 'Blog "' . $blog->title . '" saved' . ($blog->is_published ? ' and published.' : ' as a draft.'));
    }

    public function edit(Blog $blog)
    {
        abort_if($blog->isDelete, 404);

        return view('admin.blogs.form', ['blog' => $blog, 'categories' => $this->categories()]);
    }

    public function update(Request $request, Blog $blog)
    {
        abort_if($blog->isDelete, 404);
        $data = $this->validated($request, $blog);

        if ($request->boolean('remove_image')) {
            $this->deleteImage(Blog::UPLOAD_DIR, $blog->featured_image);
            $data['featured_image'] = null;
        } else {
            $data['featured_image'] = $this->storeImage($request->file('featured_image'), Blog::UPLOAD_DIR, $blog->featured_image);
        }

        $blog->update($data + ['strIP' => $request->ip()]);

        return redirect()->route('blogs.index')->with('success', 'Blog updated.');
    }

    public function togglePublish(Blog $blog)
    {
        abort_if($blog->isDelete, 404);

        $publish = !$blog->is_published;
        $blog->update([
            'is_published' => $publish ? 1 : 0,
            'published_at' => $publish ? ($blog->published_at ?: now()) : $blog->published_at,
        ]);

        return back()->with('success', $publish ? 'Blog published on the website.' : 'Blog unpublished (hidden from the website).');
    }

    public function destroy(Blog $blog)
    {
        // Soft delete; the slug is freed so it can be reused.
        $blog->update(['isDelete' => 1, 'is_published' => 0, 'slug' => $blog->slug . '-deleted-' . $blog->blog_id]);

        return redirect()->route('blogs.index')->with('success', 'Blog deleted.');
    }

    private function validated(Request $request, ?Blog $blog = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title'))]);

        $data = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => ['required', 'string', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('blogs', 'slug')->ignore(optional($blog)->blog_id, 'blog_id')],
            'category' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:500',
            'content' => 'required|string|max:200000',
            'author_name' => 'nullable|string|max:100',
            'author_designation' => 'nullable|string|max:150',
            'tags' => 'nullable|string|max:255',
            'read_minutes' => 'nullable|integer|min:1|max:120',
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:500',
            'is_published' => 'required|in:0,1',
            'published_at' => 'nullable|date',
            'featured_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ], [
            'slug.unique' => 'Another blog already uses this URL slug.',
            'slug.regex' => 'The slug may contain only lowercase letters, numbers and hyphens.',
        ]);

        $data['content'] = LegalContent::clean($data['content']);
        if (trim(strip_tags($data['content'])) === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['content' => 'Please write the blog content.']);
        }
        $data['tags'] = collect(explode(',', (string) ($data['tags'] ?? '')))->map(fn ($t) => trim($t))->filter()->unique()->implode(', ') ?: null;
        $data['published_at'] = $data['published_at'] ?? null;
        if ($data['is_published'] && !$data['published_at']) {
            $data['published_at'] = optional($blog)->published_at ?: now();
        }
        unset($data['featured_image']);

        return $data;
    }

    private function categories()
    {
        return Blog::notDeleted()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');
    }
}
