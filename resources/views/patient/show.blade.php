
<style>
/* ==========================================
   SALEXO DENTAL - PATIENT NAVIGATION FIX
========================================== */

/* Main tabs container */
ul.nav.nav-pills.animation-nav {
    display: flex;
    gap: 6px;
    padding: 6px;
    background: #FFFFFF !important;
    border: 1px solid #E3EBF3;
    border-radius: 10px;
}

/* Each tab item */
ul.nav.nav-pills.animation-nav > .nav-item {
    position: relative;
}

/* Default tabs */
ul.nav.nav-pills.animation-nav > .nav-item > .nav-link {
    background: transparent !important;
    color: #344B65 !important;
    border: 1px solid transparent !important;
    border-radius: 7px !important;
    padding: 10px 12px !important;
    font-size: 13px;
    font-weight: 500;
    text-align: center;
    transition: all 0.2s ease;
    box-shadow: none !important;
}

/* Hover effect */
ul.nav.nav-pills.animation-nav > .nav-item > .nav-link:hover {
    background: #EAF3F9 !important;
    color: #203D69 !important;
}

/* Active tab */
ul.nav.nav-pills.animation-nav > .nav-item > .nav-link.active,
ul.nav.nav-pills.animation-nav > .nav-item > .nav-link.active:hover,
ul.nav.nav-pills.animation-nav > .nav-item > .nav-link[aria-selected="true"] {
    background: #203D69 !important;
    background-color: #203D69 !important;
    color: #FFFFFF !important;
    border-color: #203D69 !important;
    border-radius: 7px !important;
    box-shadow: 0 3px 8px rgba(32, 61, 105, 0.18) !important;
    font-weight: 600 !important;
}

/* Remove Velzon animated underline/background */
ul.nav.nav-pills.animation-nav .nav-link::before,
ul.nav.nav-pills.animation-nav .nav-link::after,
ul.nav.nav-pills.animation-nav .animation-nav-item {
    display: none !important;
}

/* Responsive tabs */
@media (max-width: 991px) {
    ul.nav.nav-pills.animation-nav {
        flex-wrap: wrap;
    }

    ul.nav.nav-pills.animation-nav > .nav-item {
        flex: 1 1 auto;
    }

    ul.nav.nav-pills.animation-nav > .nav-item > .nav-link {
        padding: 9px 10px !important;
        font-size: 12px;
    }
}
</style>

<ul class="nav nav-pills animation-nav nav-justified mb-3" role="tablist">
    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('patient_treatments.index')) active @endif || @if (request()->routeIs('patient_treatments.create')) active @endif"
            href="{{ route('patient_treatments.index', $id) }}" role="tab">
            Patient Treatments
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('quotation.index')) active @endif || @if (request()->routeIs('quotation.create')) active @endif"
            href="{{ route('quotation.index', $id) }}" role="tab">
            Quotation
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('patientconcernform.index')) active @endif || @if (request()->routeIs('patientconcernform.create')) active @endif"
            href="{{ route('patientconcernform.index', $id) }}" role="tab">
            Consent Form
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('document.index')) active @endif" href="{{ route('document.index', $id) }}"
            role="tab">
            Documents
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('labworks.index')) active @endif" href="{{ route('labworks.index', $id) }}"
            role="tab">
            Lab work
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('prescriptions.index')) active @endif || @if (request()->routeIs('prescriptions.create')) active @endif || @if (request()->routeIs('prescriptions.edit')) active @endif"
            href="{{ route('prescriptions.index', $id) }}" role="tab">
            Prescription
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('patient_notes.index')) active @endif"
            href="{{ route('patient_notes.index', $id) }}" role="tab">
            Notes
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('orders.index')) active @endif || @if (request()->routeIs('orders.create')) active @endif"
            href="{{ route('orders.index', $id) }}" role="tab">
            Invoice
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('payments.index')) active @endif || @if (request()->routeIs('payments.edit')) active @endif"
            href="{{ route('payments.index', $id) }}" role="tab">
            Payments
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link @if (request()->routeIs('patient_appointment.index')) active @endif || @if (request()->routeIs('patient_appointment.create')) active @endif || @if (request()->routeIs('patient_appointment.edit')) active @endif"
            href="{{ route('patient_appointment.index', $id) }}" role="tab">
            Appointments
        </a>
    </li>
</ul>
