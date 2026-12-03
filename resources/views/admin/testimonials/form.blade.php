@extends('layouts.app')

@section('title', $testimonial->exists ? 'Edit Testimonial' : 'Add Testimonial')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => $testimonial->exists ? 'Edit Testimonial' : 'Add Testimonial', 'back' => route('testimonials.index')])

                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data"
                            action="{{ $testimonial->exists ? route('testimonials.update', $testimonial) : route('testimonials.store') }}">
                            @csrf
                            @if ($testimonial->exists) @method('PUT') @endif
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                                    <input type="text" name="customer_name" maxlength="100" class="form-control @error('customer_name') is-invalid @enderror" value="{{ old('customer_name', $testimonial->customer_name) }}" placeholder="Dr. Ananya Iyer" required>
                                    @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Designation / Clinic</label>
                                    <input type="text" name="designation" maxlength="150" class="form-control @error('designation') is-invalid @enderror" value="{{ old('designation', $testimonial->designation) }}" placeholder="Smile Studio · Bengaluru">
                                    @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Description <span class="text-danger">*</span></label>
                                    <textarea name="description" rows="4" maxlength="1000" class="form-control @error('description') is-invalid @enderror" required>{{ old('description', $testimonial->description) }}</textarea>
                                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Rating <span class="text-danger">*</span></label>
                                    <select name="rating" class="form-select">
                                        @for ($r = 5; $r >= 1; $r--)
                                            <option value="{{ $r }}" @selected((int) old('rating', $testimonial->rating) === $r)>{{ str_repeat('★', $r) }} ({{ $r }})</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Tag</label>
                                    <input type="text" name="tag" maxlength="40" class="form-control" value="{{ old('tag', $testimonial->tag) }}" placeholder="e.g. 3 branches">
                                    <small class="text-muted">Small label on the quote card.</small>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Sort Order</label>
                                    <input type="number" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $testimonial->sort_order) }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Status <span class="text-danger">*</span></label>
                                    <select name="iStatus" class="form-select">
                                        <option value="1" @selected((string) old('iStatus', $testimonial->iStatus) === '1')>Active</option>
                                        <option value="0" @selected((string) old('iStatus', $testimonial->iStatus) === '0')>Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Photo</label>
                                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror">
                                    @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <small class="text-muted">Square image, JPG/PNG/WebP, max 2 MB. Without a photo the initials are shown.</small>
                                </div>
                                @if ($testimonial->image_url)
                                    <div class="col-md-6 d-flex align-items-center gap-3">
                                        <img src="{{ $testimonial->image_url }}" class="rounded-circle" width="64" height="64" style="object-fit:cover" alt="">
                                        <label class="form-check-label"><input type="checkbox" name="remove_image" value="1" class="form-check-input me-1">Remove photo</label>
                                    </div>
                                @endif
                            </div>
                            <div class="mt-4 text-end">
                                <button class="btn btn-primary">{{ $testimonial->exists ? 'Update Testimonial' : 'Save Testimonial' }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
