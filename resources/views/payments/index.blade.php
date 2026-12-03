@extends('layouts.app')
@section('title', 'Payments')
@section('content')

    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">

                <div class="d-flex justify-content-between align-items-center m-3">
                    <h5 class="mb-0">Name: {{ $patient->name }} | Mobile No: {{ $patient->mobile1 }}</h5>
                    <a href="{{ route('patient.index') }}" class="btn btn-sm btn-primary shadow-sm">
                        <i class="fas fa-arrow-left fa-sm text-white-50"></i> Back
                    </a>
                </div>

                @include('common.alert')
                @include('patient.show', ['id' => $patient->id])

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Payments</h5>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                            data-bs-target="#paymentModal">
                            + Add Payment
                        </button>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Sr. No</th>
                                    <th>Invoice No</th>
                                    <th>Payment Date</th>
                                    <th>Amount</th>
                                    <th>Mode</th>
                                    <th>Comments</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payments as $key => $payment)
                                    <tr>
                                        <td>{{ $payments->firstItem() + $key }}</td>
                                        <td>{{ $payment->order->invoice_no }}</td>
                                        <td>{{ date('d-m-Y', strtotime($payment->payment_date)) }}</td>
                                        <td>{{ number_format($payment->amount, 2) }}</td>
                                        <td>{{ $payment->mode }}</td>
                                        <td>{{ $payment->comments }}</td>
                                        <td>
                                            <a href="{{ route('payments.edit', $payment->id) }}"
                                                class="btn btn-primary btn-sm">Edit</a>
                                            <button class="btn btn-sm btn-primary delete-payment"
                                                data-id="{{ $payment->id }}" data-bs-toggle="modal"
                                                data-bs-target="#deleteRecordModal">
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="d-flex justify-content-center mt-3">
                            {{ $payments->links('pagination::bootstrap-4') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentModalLabel">Make Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('payments.store') }}" method="POST" onsubmit="return validatePaymentAmount();">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="patient_id" value="{{ $patient->id }}">

                        <div class="mb-3">
                            <label for="payment_order_id" class="form-label">Invoice<span
                                    class="text-danger">*</span></label>
                            <select name="order_id" id="payment_order_id" class="form-select" required>
                                <option value="" selected disabled>Select an invoice</option>
                                @foreach ($orders as $order)
                                    <option value="{{ $order->id }}"
                                        data-due="{{ $order->net_amount - $order->payments->sum('amount') }}">
                                        Invoice #{{ $order->invoice_no }} (Due:
                                        {{ number_format($order->net_amount - $order->payments->sum('amount'), 2) }})
                                    </option>
                                @endforeach
                            </select>
                            @if ($orders->isEmpty())
                                <small class="text-muted">There are no outstanding invoices for this patient.</small>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="payment_date" class="form-label">Payment Date<span
                                    class="text-danger">*</span></label>
                            <input type="date" name="payment_date" id="payment_date" class="form-control"
                                value="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="mb-3">
                            <label for="payment_amount" class="form-label">Amount<span class="text-danger">*</span></label>
                            <input type="text" name="amount" id="payment_amount" class="form-control" maxlength="10"
                                required oninput="this.value = this.value.replace(/[^0-9.]/g, '')">
                            <small class="text-danger" id="paymentError"></small>
                        </div>

                        <div class="mb-3">
                            <label for="payment_mode" class="form-label">Payment Mode<span
                                    class="text-danger">*</span></label>
                            <select name="mode" id="payment_mode" class="form-select" required>
                                <option value="Cash">Cash</option>
                                <option value="Online">Online</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="payment_comments" class="form-label">Comments</label>
                            <textarea name="comments" id="payment_comments" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary" @disabled($orders->isEmpty())>Submit Payment</button>
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- Delete Modal Start -->
    <div class="modal fade zoomIn" id="deleteRecordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mt-2 text-center">
                        <lord-icon src="https://cdn.lordicon.com/gsqxdxog.json" trigger="loop"
                            colors="primary:#f7b84b,secondary:#f06548" style="width : 100px; height : 100px">
                        </lord-icon>
                        <div class="mt-4 pt-2 fs-15 mx-4 mx-sm-5">
                            <h4>Are you Sure?</h4>
                            <p class="text-muted mx-4 mb-0">Are you sure you want to remove this payment?</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-center mt-4 mb-2">
                        <button type="button" class="btn btn-primary" id="confirmDelete">Yes, Delete It!</button>
                        <button type="button" class="btn w-sm btn-primary" data-bs-dismiss="modal">Close</button>
                        <form id="deleteForm" method="POST">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="payment_id" id="deleteid" value="">
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Delete Modal End -->

@endsection



@section('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        let maxDueAmount = 0;

        $(document).ready(function() {
            $("#payment_order_id").on("change", function() {
                const selectedInvoice = this.options[this.selectedIndex];
                maxDueAmount = parseFloat(selectedInvoice.dataset.due) || 0;
                $("#payment_amount").val(maxDueAmount);
                $("#paymentError").text("");
            });

            $(".delete-payment").on("click", function() {
                let id = $(this).data("id");
                $("#deleteid").val(id);
            });

            // Confirm Delete Button Click
            $("#confirmDelete").on("click", function() {
                let id = $("#deleteid").val();
                let actionUrl = "{{ route('payments.destroy', ':id') }}".replace(':id', id);
                $("#deleteForm").attr("action", actionUrl);
                $("#deleteForm").submit();
            });
        });

        function validatePaymentAmount() {
            const enteredAmount = parseFloat(document.getElementById('payment_amount').value);

            if (enteredAmount > maxDueAmount) {
                document.getElementById('paymentError').textContent =
                    'Error: Payment amount cannot exceed the due amount of ' + maxDueAmount;
                return false;
            }

            return true;
        }
    </script>
@endsection
