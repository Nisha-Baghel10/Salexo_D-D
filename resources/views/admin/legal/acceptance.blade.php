@extends('layouts.app')

@section('title', 'Accepted Terms')

@section('content')
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @include('admin.partials.page_header', ['title' => 'Accepted Terms & Conditions', 'back' => route('legal.acceptances')])
                <div class="card">
                    <div class="card-body">
                        <table class="table table-sm w-auto mb-4">
                            <tr><th class="pe-4">Clinic</th><td>{{ optional($acceptance->clinic)->name }} ({{ optional($acceptance->clinic)->email }}, {{ optional($acceptance->clinic)->mobile_no }})</td></tr>
                            <tr><th>Document</th><td>{{ $acceptance->title }} · version {{ $acceptance->version }}</td></tr>
                            <tr><th>Accepted on</th><td>{{ $acceptance->accepted_at->format('d-m-Y h:i:s A') }}</td></tr>
                            <tr><th>IP / Browser</th><td>{{ $acceptance->ip_address }} · <small>{{ $acceptance->user_agent }}</small></td></tr>
                            <tr><th>Emailed to clinic</th><td>{{ $acceptance->emailed_at ? $acceptance->emailed_at->format('d-m-Y h:i A') : 'Not yet (sent after email verification)' }}</td></tr>
                            <tr><th>Content SHA-256</th><td><code>{{ $acceptance->content_hash }}</code>
                                {!! $hashOk ? '<span class="badge bg-success ms-1">Copy intact</span>' : '<span class="badge bg-danger ms-1">Copy does not match hash</span>' !!}</td></tr>
                        </table>
                        <h5>Text accepted by the clinic</h5>
                        <div class="border rounded p-3">{!! $content !!}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
