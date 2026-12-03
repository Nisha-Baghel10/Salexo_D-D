<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesImageUploads;
use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Super Admin: testimonials shown on the website home page. */
class TestimonialController extends Controller
{
    use HandlesImageUploads;

    public function index(Request $request)
    {
        $testimonials = Testimonial::notDeleted()
            ->when($request->filled('search'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('customer_name', 'like', '%' . $request->search . '%')
                    ->orWhere('designation', 'like', '%' . $request->search . '%');
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('iStatus', (int) $request->status))
            ->orderBy('sort_order')->orderByDesc('testimonial_id')
            ->paginate(20)->withQueryString();

        return view('admin.testimonials.index', compact('testimonials'));
    }

    public function create()
    {
        return view('admin.testimonials.form', ['testimonial' => new Testimonial(['rating' => 5, 'iStatus' => 1, 'sort_order' => 0])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['image'] = $this->storeImage($request->file('image'), Testimonial::UPLOAD_DIR);

        Testimonial::create($data + ['created_by' => Auth::id(), 'strIP' => $request->ip()]);

        return redirect()->route('testimonials.index')->with('success', 'Testimonial added.');
    }

    public function edit(Testimonial $testimonial)
    {
        abort_if($testimonial->isDelete, 404);

        return view('admin.testimonials.form', compact('testimonial'));
    }

    public function update(Request $request, Testimonial $testimonial)
    {
        abort_if($testimonial->isDelete, 404);
        $data = $this->validated($request, $testimonial);

        if ($request->boolean('remove_image')) {
            $this->deleteImage(Testimonial::UPLOAD_DIR, $testimonial->image);
            $data['image'] = null;
        } else {
            $data['image'] = $this->storeImage($request->file('image'), Testimonial::UPLOAD_DIR, $testimonial->image);
        }

        $testimonial->update($data + ['strIP' => $request->ip()]);

        return redirect()->route('testimonials.index')->with('success', 'Testimonial updated.');
    }

    public function toggleStatus(Testimonial $testimonial)
    {
        abort_if($testimonial->isDelete, 404);
        $testimonial->update(['iStatus' => $testimonial->iStatus ? 0 : 1]);

        return back()->with('success', $testimonial->iStatus ? 'Testimonial is now shown on the website.' : 'Testimonial hidden from the website.');
    }

    public function destroy(Testimonial $testimonial)
    {
        $testimonial->update(['isDelete' => 1, 'iStatus' => 0]);

        return redirect()->route('testimonials.index')->with('success', 'Testimonial deleted.');
    }

    private function validated(Request $request, ?Testimonial $testimonial = null): array
    {
        return $request->validate([
            'customer_name' => 'required|string|max:100',
            'designation' => 'nullable|string|max:150',
            'tag' => 'nullable|string|max:40',
            'description' => 'required|string|max:1000',
            'rating' => 'required|integer|min:1|max:5',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'iStatus' => 'required|in:0,1',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [], ['customer_name' => 'customer name', 'iStatus' => 'status']) + ['sort_order' => (int) $request->input('sort_order', 0)];
    }
}
