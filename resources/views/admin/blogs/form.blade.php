@extends('layouts.app')

@section('title', $blog->exists ? 'Edit Blog' : 'Add Blog')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => $blog->exists ? 'Edit Blog' : 'Add Blog', 'back' => route('blogs.index')])

                <form method="POST" enctype="multipart/form-data" action="{{ $blog->exists ? route('blogs.update', $blog->blog_id) : route('blogs.store') }}">
                    @csrf
                    @if ($blog->exists) @method('PUT') @endif
                    <div class="row">
                        <div class="col-xl-8">
                            <div class="card">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Title <span class="text-danger">*</span></label>
                                        <input type="text" name="title" id="blog-title" maxlength="200" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $blog->title) }}" required>
                                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">URL Slug</label>
                                        <div class="input-group">
                                            <span class="input-group-text">{{ url('/blog') }}/</span>
                                            <input type="text" name="slug" id="blog-slug" maxlength="220" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $blog->slug) }}" placeholder="created from the title">
                                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Short Description</label>
                                        <textarea name="description" rows="2" maxlength="500" class="form-control @error('description') is-invalid @enderror" placeholder="Shown in blog lists and as the article intro">{{ old('description', $blog->description) }}</textarea>
                                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="mb-1">
                                        <label class="form-label">Content <span class="text-danger">*</span></label>
                                        <textarea name="content" rows="16" class="form-control js-editor @error('content') is-invalid @enderror">{{ old('content', $blog->content) }}</textarea>
                                        @error('content')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                        <small class="text-muted">Use "Section heading" (H2) for main sections: they build the article's table of contents.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header"><h6 class="card-title mb-0">SEO</h6></div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Meta Title</label>
                                        <input type="text" name="meta_title" maxlength="200" class="form-control" value="{{ old('meta_title', $blog->meta_title) }}" placeholder="Defaults to the title">
                                    </div>
                                    <div>
                                        <label class="form-label">Meta Description</label>
                                        <textarea name="meta_description" rows="2" maxlength="500" class="form-control" placeholder="Defaults to the short description">{{ old('meta_description', $blog->meta_description) }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4">
                            <div class="card">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Status <span class="text-danger">*</span></label>
                                        <select name="is_published" class="form-select">
                                            <option value="0" @selected((string) old('is_published', $blog->is_published) === '0')>Draft (not on website)</option>
                                            <option value="1" @selected((string) old('is_published', $blog->is_published) === '1')>Published</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Publish Date</label>
                                        <input type="datetime-local" name="published_at" class="form-control @error('published_at') is-invalid @enderror" value="{{ old('published_at', optional($blog->published_at)->format('Y-m-d\TH:i')) }}">
                                        <small class="text-muted">Leave empty to publish now. A future date schedules the post.</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Category</label>
                                        <input type="text" name="category" list="blog-categories" maxlength="60" class="form-control" value="{{ old('category', $blog->category) }}" placeholder="e.g. Clinic Operations">
                                        <datalist id="blog-categories">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Tags</label>
                                        <input type="text" name="tags" maxlength="255" class="form-control" value="{{ old('tags', $blog->tags) }}" placeholder="Comma separated">
                                    </div>
                                    <div class="row g-2 mb-3">
                                        <div class="col-7"><label class="form-label">Author</label><input type="text" name="author_name" maxlength="100" class="form-control" value="{{ old('author_name', $blog->author_name) }}"></div>
                                        <div class="col-5"><label class="form-label">Read time</label><input type="number" name="read_minutes" min="1" max="120" class="form-control" value="{{ old('read_minutes', $blog->read_minutes) }}" placeholder="auto"></div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Author Designation</label>
                                        <input type="text" name="author_designation" maxlength="150" class="form-control" value="{{ old('author_designation', $blog->author_designation) }}">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Featured Image</label>
                                        <input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp" class="form-control @error('featured_image') is-invalid @enderror">
                                        @error('featured_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <small class="text-muted">16:9, JPG/PNG/WebP, max 3 MB. Without an image a generated cover is shown.</small>
                                    </div>
                                    @if ($blog->image_url)
                                        <img src="{{ $blog->image_url }}" class="img-fluid rounded mb-2" alt="">
                                        <label class="form-check-label d-block"><input type="checkbox" name="remove_image" value="1" class="form-check-input me-1">Remove image</label>
                                    @endif
                                </div>
                            </div>
                            <button class="btn btn-primary w-100">{{ $blog->exists ? 'Update Blog' : 'Save Blog' }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @include('admin.partials.editor')
    <script>
        (function () {
            var title = document.getElementById('blog-title'), slug = document.getElementById('blog-slug');
            var touched = !!slug.value;
            slug.addEventListener('input', function () { touched = true; });
            title.addEventListener('input', function () {
                if (touched) return;
                slug.value = title.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
            });
        })();
    </script>
@endsection
