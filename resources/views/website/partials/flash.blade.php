{{-- Flash messages (success / error) from Laravel, styled for the website --}}
@if (session('success') || session('error') || (isset($errors) && $errors->any() && !View::hasSection('inline_errors')))
  <div class="site-flash-wrap">
    @if (session('success'))
      <div class="site-flash ok" role="status"><span>✓</span>{{ session('success') }}<button type="button" aria-label="Dismiss" onclick="this.parentElement.remove()">✕</button></div>
    @endif
    @if (session('error'))
      <div class="site-flash err" role="alert"><span>!</span>{{ session('error') }}<button type="button" aria-label="Dismiss" onclick="this.parentElement.remove()">✕</button></div>
    @endif
    @if (isset($errors) && $errors->any() && !View::hasSection('inline_errors'))
      <div class="site-flash err" role="alert"><span>!</span>{{ $errors->first() }}<button type="button" aria-label="Dismiss" onclick="this.parentElement.remove()">✕</button></div>
    @endif
  </div>
@endif
