@extends('layouts.app')

@section('title', $plan->exists ? 'Edit Plan' : 'Add Plan')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">

                @include('common.alert')

                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                            <h4 class="mb-sm-0">{{ $plan->exists ? 'Edit Plan' : 'Add Plan' }}</h4>
                            <a href="{{ route('plans.index') }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        @if ($plan->exists)
                            <div class="alert alert-info">
                                Changes apply to new purchases only. Clinics that already bought this plan keep the
                                price and dates they paid for.
                            </div>
                        @endif

                        <form method="POST" action="{{ $plan->exists ? route('plans.update', $plan) : route('plans.store') }}" autocomplete="off">
                            @csrf
                            @if ($plan->exists)
                                @method('PUT')
                            @endif

                            <div class="row gy-3">
                                <div class="col-lg-6">
                                    <label class="form-label">Plan Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" maxlength="100" class="form-control @error('name') is-invalid @enderror"
                                        value="{{ old('name', $plan->name) }}" placeholder="e.g. Annual Plan 2026-27" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-lg-3">
                                    <label class="form-label">Price (&#8377;) <span class="text-danger">*</span></label>
                                    <input type="number" name="price" step="0.01" min="1" class="form-control @error('price') is-invalid @enderror"
                                        value="{{ old('price', $plan->price) }}" required>
                                    @error('price')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-lg-3">
                                    <label class="form-label">Status <span class="text-danger">*</span></label>
                                    <select name="iStatus" class="form-select">
                                        <option value="1" {{ (string) old('iStatus', $plan->iStatus) === '1' ? 'selected' : '' }}>Active</option>
                                        <option value="0" {{ (string) old('iStatus', $plan->iStatus) === '0' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>

                                <div class="col-lg-4">
                                    <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                    <input type="date" name="start_date" id="start_date"
                                        class="form-control @error('start_date') is-invalid @enderror"
                                        value="{{ old('start_date', optional($plan->start_date)->format('Y-m-d')) }}" required>
                                    @error('start_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-lg-4">
                                    <label class="form-label">Duration (days)</label>
                                    <input type="number" id="duration_days" min="1" class="form-control"
                                        value="{{ old('start_date') && old('end_date') ? '' : $plan->duration_days }}">
                                    <small class="text-muted">Type days to fill the end date, or pick both dates.</small>
                                </div>

                                <div class="col-lg-4">
                                    <label class="form-label">End Date <span class="text-danger">*</span></label>
                                    <input type="date" name="end_date" id="end_date"
                                        class="form-control @error('end_date') is-invalid @enderror"
                                        value="{{ old('end_date', optional($plan->end_date)->format('Y-m-d')) }}" required>
                                    @error('end_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <div class="alert alert-light border mb-0">
                                        Total days: <strong id="total-days">-</strong>
                                        <small class="text-muted d-block">
                                            Start and end dates are both included. A clinic that buys this plan gets access
                                            from the later of the start date and the payment date (or the day after its
                                            current plan ends) until the end date.
                                        </small>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" rows="2" maxlength="500" class="form-control">{{ old('description', $plan->description) }}</textarea>
                                    <small class="text-muted">Shown under the price on the website. Leave empty for an automatic "≈ ₹ per month" note.</small>
                                </div>

                                <div class="col-12"><h6 class="mt-2 mb-0">Website display</h6></div>
                                <div class="col-lg-4">
                                    <label class="form-label">Tagline</label>
                                    <input type="text" name="tagline" maxlength="100" class="form-control @error('tagline') is-invalid @enderror"
                                        value="{{ old('tagline', $plan->tagline) }}" placeholder="e.g. 12 months">
                                </div>
                                <div class="col-lg-2">
                                    <label class="form-label">Sort order</label>
                                    <input type="number" name="sort_order" min="0" class="form-control" value="{{ old('sort_order', $plan->sort_order ?? 0) }}">
                                </div>
                                <div class="col-lg-6 d-flex align-items-end gap-4">
                                    <input type="hidden" name="show_on_website" value="0">
                                    <label class="form-check-label"><input type="checkbox" name="show_on_website" value="1" class="form-check-input me-1"
                                        @checked(old('show_on_website', $plan->exists ? $plan->show_on_website : 1))>Show on website /plans</label>
                                    <input type="hidden" name="is_featured" value="0">
                                    <label class="form-check-label"><input type="checkbox" name="is_featured" value="1" class="form-check-input me-1"
                                        @checked(old('is_featured', $plan->is_featured))>Highlight as "Best value"</label>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Features</label>
                                    <textarea name="features" rows="5" maxlength="3000" class="form-control @error('features') is-invalid @enderror"
                                        placeholder="One feature per line, e.g.&#10;All features unlocked&#10;Priority WhatsApp support">{{ old('features', $plan->features) }}</textarea>
                                    <small class="text-muted">One per line. Listed with a ✓ on the plan card.</small>
                                </div>
                            </div>

                            <div class="mt-4 text-end">
                                <button type="submit" class="btn btn-primary">{{ $plan->exists ? 'Update Plan' : 'Save Plan' }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function() {
            var start = document.getElementById('start_date');
            var end = document.getElementById('end_date');
            var days = document.getElementById('duration_days');
            var total = document.getElementById('total-days');
            var DAY = 24 * 60 * 60 * 1000;

            function parse(value) {
                return value ? new Date(value + 'T00:00:00Z') : null;
            }

            function fromDates() {
                var s = parse(start.value), e = parse(end.value);
                if (s && e && e >= s) {
                    var n = Math.round((e - s) / DAY) + 1;
                    days.value = n;
                    total.textContent = n + ' days';
                } else {
                    total.textContent = '-';
                }
            }

            function fromDays() {
                var s = parse(start.value), n = parseInt(days.value, 10);
                if (s && n > 0) {
                    end.value = new Date(s.getTime() + (n - 1) * DAY).toISOString().slice(0, 10);
                    total.textContent = n + ' days';
                }
            }

            start.addEventListener('change', function() { days.value ? fromDays() : fromDates(); });
            end.addEventListener('change', fromDates);
            days.addEventListener('input', fromDays);
            fromDates();
        })();
    </script>
@endsection
