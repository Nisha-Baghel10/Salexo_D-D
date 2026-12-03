<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ $acceptance->title }} v{{ $acceptance->version }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #243B56; line-height: 1.55; }
        h1 { font-size: 18px; color: #203D69; margin: 0 0 4px; }
        h2 { font-size: 13px; color: #203D69; margin: 16px 0 6px; }
        .meta { border: 1px solid #dfe7f1; padding: 8px 10px; margin: 10px 0 16px; font-size: 10px; }
        .meta td { padding: 2px 8px 2px 0; }
    </style>
</head>

<body>
    <h1>{{ $acceptance->title }}</h1>
    <div>{{ $company }} · Version {{ $acceptance->version }}</div>
    <table class="meta">
        <tr><td>Accepted by</td><td>{{ $clinic->name }} ({{ $clinic->doctor }})</td></tr>
        <tr><td>Email / Mobile</td><td>{{ $clinic->email }} / {{ $clinic->mobile_no }}</td></tr>
        <tr><td>Accepted on</td><td>{{ $acceptance->accepted_at->timezone(config('app.timezone'))->format('d-m-Y h:i:s A') }}</td></tr>
        <tr><td>IP address</td><td>{{ $acceptance->ip_address }}</td></tr>
        <tr><td>Content SHA-256</td><td>{{ $acceptance->content_hash }}</td></tr>
    </table>
    {!! \App\Services\LegalContent::forDisplay($acceptance->content_snapshot) !!}
</body>

</html>
