{{-- @include('admin.partials.page_header', ['title' => '...', 'action' => ['url' => ..., 'label' => ...], 'back' => url]) --}}
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0">{{ $title }}</h4>
            <div class="d-flex gap-2">
                @isset($back)
                    <a href="{{ $back }}" class="btn btn-sm btn-light"><i class="ri-arrow-left-line align-middle"></i> Back</a>
                @endisset
                @foreach ($actions ?? [] as $action)
                    <a href="{{ $action['url'] }}" class="btn btn-sm {{ $action['class'] ?? 'btn-primary' }}" @if (!empty($action['target'])) target="{{ $action['target'] }}" @endif>
                        @if (!empty($action['icon']))<i class="{{ $action['icon'] }} align-middle me-1"></i>@endif{{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>
