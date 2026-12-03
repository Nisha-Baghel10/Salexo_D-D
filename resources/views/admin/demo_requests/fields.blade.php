@extends('layouts.app')

@section('title', 'Demo Form Fields')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('common.alert')
                @include('admin.partials.page_header', ['title' => 'Request a Demo · Form Fields', 'back' => route('demo_requests.index')])
                @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                <div class="alert alert-info">
                    These fields appear in the "Request a Demo" popup on every website page, in this order.
                    <strong>Name, Email and Mobile</strong> are always shown and required (the OTP is sent to the email).
                    Other fields can be switched off, made optional or required, and you can add your own.
                </div>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light"><tr><th style="width:80px">Order</th><th>Label</th><th>Type</th><th>Placeholder / options</th><th>Max length</th><th>Required</th><th>Shown</th><th></th></tr></thead>
                                <tbody>
                                    @foreach ($fields as $field)
                                        @php $f = 'field-form-' . $field->id; @endphp
                                        <tr>
                                            <td><input form="{{ $f }}" type="number" name="sort_order" class="form-control form-control-sm" value="{{ $field->sort_order }}" min="0"></td>
                                            <td><input form="{{ $f }}" type="text" name="label" class="form-control form-control-sm" value="{{ $field->label }}" maxlength="100" required>
                                                <small class="text-muted">{{ $field->field_key }}{{ $field->is_system ? ' · built-in' : '' }}</small></td>
                                            <td>
                                                @if ($field->is_system)
                                                    <input form="{{ $f }}" type="hidden" name="type" value="{{ $field->type }}">{{ $types[$field->type] ?? $field->type }}
                                                @else
                                                    <select form="{{ $f }}" name="type" class="form-select form-select-sm">
                                                        @foreach ($types as $k => $v)<option value="{{ $k }}" @selected($field->type === $k)>{{ $v }}</option>@endforeach
                                                    </select>
                                                @endif
                                            </td>
                                            <td>
                                                <input form="{{ $f }}" type="text" name="placeholder" class="form-control form-control-sm mb-1" value="{{ $field->placeholder }}" maxlength="150" placeholder="Placeholder">
                                                @if (!$field->is_system)
                                                    <textarea form="{{ $f }}" name="options" rows="2" class="form-control form-control-sm" placeholder="Dropdown options, one per line">{{ $field->options }}</textarea>
                                                @endif
                                            </td>
                                            <td><input form="{{ $f }}" type="number" name="max_length" class="form-control form-control-sm" value="{{ $field->max_length }}" min="1" max="2000"></td>
                                            <td>
                                                @if ($field->isLocked())<span class="badge bg-primary">Always</span><input form="{{ $f }}" type="hidden" name="is_required" value="1">
                                                @else<input form="{{ $f }}" type="checkbox" name="is_required" value="1" class="form-check-input" @checked($field->is_required)>@endif
                                            </td>
                                            <td>
                                                @if ($field->isLocked())<span class="badge bg-primary">Always</span><input form="{{ $f }}" type="hidden" name="is_active" value="1">
                                                @else<input form="{{ $f }}" type="checkbox" name="is_active" value="1" class="form-check-input" @checked($field->is_active)>@endif
                                            </td>
                                            <td class="text-nowrap">
                                                <form method="POST" action="{{ route('demo_requests.fields.update', $field->id) }}" id="{{ $f }}" class="d-inline">@csrf @method('PUT')
                                                    <button class="btn btn-sm btn-soft-primary">Save</button></form>
                                                @unless ($field->is_system)
                                                    <form method="POST" action="{{ route('demo_requests.fields.destroy', $field->id) }}" class="d-inline" onsubmit="return confirm('Delete this field?');">@csrf @method('DELETE')
                                                        <button class="btn btn-sm btn-soft-danger">Delete</button></form>
                                                @endunless
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h6 class="card-title mb-0">Add a field</h6></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('demo_requests.fields.store') }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-md-3"><label class="form-label">Label</label><input type="text" name="label" class="form-control" maxlength="100" placeholder="e.g. Number of chairs" required></div>
                            <div class="col-md-2"><label class="form-label">Type</label>
                                <select name="type" class="form-select">@foreach ($types as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                            <div class="col-md-3"><label class="form-label">Placeholder / options</label><input type="text" name="placeholder" class="form-control mb-1" maxlength="150" placeholder="Placeholder">
                                <textarea name="options" rows="1" class="form-control" placeholder="Dropdown: one option per line"></textarea></div>
                            <div class="col-md-1"><label class="form-label">Order</label><input type="number" name="sort_order" class="form-control" value="{{ ($fields->max('sort_order') ?? 0) + 10 }}"></div>
                            <div class="col-md-2">
                                <label class="form-check-label d-block"><input type="checkbox" name="is_required" value="1" class="form-check-input me-1">Required</label>
                                <label class="form-check-label d-block"><input type="checkbox" name="is_active" value="1" class="form-check-input me-1" checked>Shown</label>
                            </div>
                            <div class="col-md-1"><button class="btn btn-primary w-100">Add</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
