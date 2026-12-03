@if ($payment->status === 'paid')
    <span class="badge bg-success">Paid</span>
@elseif ($payment->status === 'failed')
    <span class="badge bg-danger" title="{{ $payment->failure_reason }}">Failed</span>
@else
    <span class="badge bg-info">Pending</span>
@endif
