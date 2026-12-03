@extends('layouts.app')

@section('title', 'Blogs')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => 'Blogs', 'actions' => [
                    ['url' => route('website.blog'), 'label' => 'View on website', 'class' => 'btn-light', 'target' => '_blank', 'icon' => 'ri-external-link-line'],
                    ['url' => route('blogs.create'), 'label' => 'Add Blog', 'icon' => 'ri-add-line'],
                ]])
                <div class="card">
                    <div class="card-body">
                        <form class="row g-2 mb-3" method="GET">
                            <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search title or category" value="{{ request('search') }}"></div>
                            <div class="col-md-3">
                                <select name="status" class="form-select">
                                    <option value="">All</option>
                                    <option value="1" @selected(request('status') === '1')>Published</option>
                                    <option value="0" @selected(request('status') === '0')>Draft / Unpublished</option>
                                </select>
                            </div>
                            <div class="col-md-3"><button class="btn btn-primary">Filter</button> <a href="{{ route('blogs.index') }}" class="btn btn-light">Reset</a></div>
                        </form>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light"><tr><th>Image</th><th>Title</th><th>Category</th><th>Author</th><th>Publish date</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody>
                                    @forelse ($blogs as $blog)
                                        <tr>
                                            <td>@if ($blog->image_url)<img src="{{ $blog->image_url }}" width="72" height="44" class="rounded" style="object-fit:cover" alt="">@else<span class="text-muted small">Generated art</span>@endif</td>
                                            <td style="max-width:380px;white-space:normal"><strong>{{ $blog->title }}</strong><br><small class="text-muted">/blog/{{ $blog->slug }}</small></td>
                                            <td>{{ $blog->category ?: '-' }}</td>
                                            <td>{{ $blog->author_name ?: '-' }}</td>
                                            <td>{{ optional($blog->published_at)->format('d-m-Y') ?: '-' }}</td>
                                            <td>
                                                @if ($blog->is_published && $blog->published_at && $blog->published_at->isFuture())
                                                    <span class="badge bg-info">Scheduled</span>
                                                @elseif ($blog->is_published)
                                                    <span class="badge bg-success">Published</span>
                                                @else
                                                    <span class="badge bg-secondary">Draft</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1 flex-wrap">
                                                    <a href="{{ route('blogs.edit', $blog->blog_id) }}" class="btn btn-sm btn-soft-primary">Edit</a>
                                                    @if ($blog->is_published)
                                                        <a href="{{ route('website.blog.show', $blog->slug) }}" target="_blank" class="btn btn-sm btn-soft-info">View</a>
                                                    @endif
                                                    <form method="POST" action="{{ route('blogs.publish', $blog->blog_id) }}">@csrf
                                                        <button class="btn btn-sm {{ $blog->is_published ? 'btn-soft-warning' : 'btn-soft-success' }}">{{ $blog->is_published ? 'Unpublish' : 'Publish' }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('blogs.destroy', $blog->blog_id) }}" onsubmit="return confirm('Delete this blog?');">@csrf @method('DELETE')
                                                        <button class="btn btn-sm btn-soft-danger">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center text-muted">No blogs yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $blogs->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
