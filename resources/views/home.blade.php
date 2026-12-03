@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <style>
        /* SALEXO: styles scoped to dashboard only; existing application layout unchanged */
        .salexo-dashboard {
            --sd-navy: #203D69;
            --sd-blue: #609EC2;
            --sd-border: #E5EDF5;
            --sd-muted: #70859C;
            --sd-surface: #fff;
            color: #243B56
        }

        .salexo-dashboard .sd-title {
            font-size: 16px;
            font-weight: 650;
            color: var(--sd-navy);
            margin: 0
        }

        .salexo-dashboard .sd-stat {
            height: 100%;
            border: 1px solid var(--sd-border);
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(32, 61, 105, .045);
            overflow: hidden;
            transition: box-shadow .2s, transform .2s
        }

        .salexo-dashboard .sd-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(32, 61, 105, .085)
        }

        .salexo-dashboard .sd-stat .card-body {
            padding: 20px 21px
        }

        .salexo-dashboard .sd-stat .sd-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px
        }

        .salexo-dashboard .sd-stat .sd-label {
            font-weight: 600;
            font-size: 14px;
            color: #526B86;
            margin: 0
        }

        .salexo-dashboard .sd-stat .sd-icon {
            height: 43px;
            width: 43px;
            flex: 0 0 43px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            font-size: 20px
        }

        .salexo-dashboard .sd-stat .sd-count {
            font-size: 31px;
            line-height: 1.25;
            font-weight: 750;
            color: var(--sd-navy);
            margin: 10px 0 13px
        }

        .salexo-dashboard .sd-stat .sd-link {
            font-size: 12px;
            font-weight: 650;
            color: var(--sd-navy);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px
        }

        .salexo-dashboard .sd-stat .sd-link:hover {
            color: #397DA9
        }

        .salexo-dashboard .sd-stat.sd-one {
            border-top: 3px solid #609EC2
        }

        .salexo-dashboard .sd-stat.sd-two {
            border-top: 3px solid #203D69
        }

        .salexo-dashboard .sd-stat.sd-three {
            border-top: 3px solid #47A9BD
        }

        .salexo-dashboard .sd-one .sd-icon {
            background: #E7F3F9;
            color: #337BA5
        }

        .salexo-dashboard .sd-two .sd-icon {
            background: #EAF0F8;
            color: #203D69
        }

        .salexo-dashboard .sd-three .sd-icon {
            background: #E5F6F7;
            color: #258EA3
        }

        .salexo-dashboard .sd-panel {
            border: 1px solid var(--sd-border);
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(32, 61, 105, .045);
            height: 100%;
            overflow: hidden
        }

        .salexo-dashboard .sd-panel-head {
            padding: 18px 20px;
            border-bottom: 1px solid var(--sd-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap
        }

        .salexo-dashboard .sd-panel-title {
            margin: 0;
            font-size: 15px;
            color: var(--sd-navy);
            font-weight: 700
        }

        .salexo-dashboard .sd-panel-subtitle {
            font-size: 12px;
            color: var(--sd-muted);
            margin-top: 4px
        }

        .salexo-dashboard .sd-chart-wrap {
            height: 290px;
            position: relative;
            padding: 18px 20px 20px
        }

        .salexo-dashboard .sd-chart-wrap canvas {
            width: 100% !important;
            height: 100% !important
        }

        .salexo-dashboard .sd-table {
            margin-bottom: 0;
            white-space: nowrap
        }

        .salexo-dashboard .sd-table thead th {
            background: #F0F6FB !important;
            color: var(--sd-navy) !important;
            font-size: 12px;
            font-weight: 700;
            border-bottom: 1px solid var(--sd-border) !important;
            padding: 13px 14px
        }

        .salexo-dashboard .sd-table tbody td {
            font-size: 13px;
            color: #4B607A;
            padding: 13px 14px;
            border-color: #ECF0F5;
            vertical-align: middle
        }

        .salexo-dashboard .sd-table tbody tr:hover td {
            background: #F8FBFE
        }

        .salexo-dashboard .sd-empty {
            text-align: center;
            padding: 32px 18px !important;
            color: #7990A8 !important
        }

        .salexo-dashboard .sd-outline-btn {
            background: #fff;
            border: 1px solid #C9DCEB;
            color: #203D69;
            border-radius: 7px;
            font-weight: 650;
            font-size: 12px;
            padding: 7px 12px;
            text-decoration: none;
            display: inline-block
        }

        .salexo-dashboard .sd-outline-btn:hover {
            background: #EAF3FA;
            color: #203D69
        }

        .salexo-dashboard .sd-status {
            border-radius: 30px;
            padding: 5px 10px;
            background: #E9F3FA;
            color: #2D6A93;
            font-size: 12px;
            font-weight: 650
        }

        @media(max-width:767px) {
            .salexo-dashboard .sd-chart-wrap {
                height: 250px
            }

            .salexo-dashboard .sd-stat .card-body {
                padding: 16px
            }

            .salexo-dashboard .sd-panel-head {
                padding: 15px
            }
        }
    </style>

    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid salexo-dashboard">
                <div class="row">
                    <div class="col">
                        <div class="h-100">
                            <div class="row mb-3 pb-1">
                                <div class="col-12">
                                    <div class="d-flex align-items-lg-center flex-lg-row flex-column">
                                        <div class="flex-grow-1">
                                            <h4 class="fs-16 mb-1 sd-title">Dashboard</h4>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @include('subscription.partials.expiry_banner')

                            @if (Auth::user()->role_id == 2 || Auth::user()->role_id == 3)
                                <!-- Existing three counters and existing destinations preserved. -->
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <div class="card sd-stat sd-one mb-0">
                                            <div class="card-body">
                                                <div class="sd-top">
                                                    <h5 class="sd-label">Today's Appointments</h5>
                                                    <span class="sd-icon"><i class="ri-calendar-check-line"></i></span>
                                                </div>
                                                <div class="sd-count">{{ $todayAppointmentsCount }}</div>
                                                <a href="{{ route('patient_appointment.today') }}" class="sd-link">View
                                                    Details <i class="ri-arrow-right-line"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card sd-stat sd-two mb-0">
                                            <div class="card-body">
                                                <div class="sd-top">
                                                    <h5 class="sd-label">Pending Collection Labwork</h5>
                                                    <span class="sd-icon"><i class="ri-flask-line"></i></span>
                                                </div>
                                                <div class="sd-count">{{ $pendingCollectedCount }}</div>
                                                <a href="{{ route('labworks.full_list', ['filter' => 'pending_collection']) }}"
                                                    class="sd-link">View Details <i class="ri-arrow-right-line"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card sd-stat sd-three mb-0">
                                            <div class="card-body">
                                                <div class="sd-top">
                                                    <h5 class="sd-label">Pending Received Labwork</h5>
                                                    <span class="sd-icon"><i class="ri-inbox-archive-line"></i></span>
                                                </div>
                                                <div class="sd-count">{{ $pendingReceivedCount }}</div>
                                                <a href="{{ route('labworks.full_list', ['filter' => 'pending_received']) }}"
                                                    class="sd-link">View Details <i class="ri-arrow-right-line"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Month-wise dashboard chart data from the database. -->
                                <div class="row g-3 mb-4">
                                    <div class="col-lg-6">
                                        <div class="sd-panel">
                                            <div class="sd-panel-head">
                                                <div>
                                                    <h5 class="sd-panel-title">New Patients — Month Wise</h5>
                                                    <div class="sd-panel-subtitle">Patients registered during
                                                        {{ now()->year }}</div>
                                                </div><i class="ri-group-line" style="color:#609EC2;font-size:23px"></i>
                                            </div>
                                            <div class="sd-chart-wrap"><canvas id="salexoPatientsChart"
                                                    aria-label="Monthly new patients chart" role="img"></canvas></div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="sd-panel">
                                            <div class="sd-panel-head">
                                                <div>
                                                    <h5 class="sd-panel-title">Monthly Revenue</h5>
                                                    <div class="sd-panel-subtitle">Revenue collected during
                                                        {{ now()->year }}</div>
                                                </div><i class="ri-line-chart-line"
                                                    style="color:#203D69;font-size:23px"></i>
                                            </div>
                                            <div class="sd-chart-wrap"><canvas id="salexoRevenueChart"
                                                    aria-label="Monthly revenue chart" role="img"></canvas></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Today's appointments are loaded from the database. -->
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <div class="sd-panel">
                                            <div class="sd-panel-head">
                                                <div>
                                                    <h5 class="sd-panel-title">Today's Appointments</h5>
                                                    <div class="sd-panel-subtitle">{{ now()->format('d M Y') }}</div>
                                                </div>
                                                <a href="{{ route('patient_appointment.today') }}"
                                                    class="sd-outline-btn">View All <i
                                                        class="ri-arrow-right-line ms-1"></i></a>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table sd-table align-middle">
                                                    <thead>
                                                        <tr>
                                                            <th>Sr No.</th>
                                                            <th>Patient Name</th>
                                                            <th>Doctor Name</th>
                                                            <th>Mobile</th>
                                                            <th>Appointment Date</th>
                                                            <th>Appointment Time</th>
                                                            <th>Appointment Confirm?</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse(($todayAppointmentRows ?? []) as $appointment)
                                                            <tr>
                                                                <td>{{ $loop->iteration }}</td>
                                                                <td>{{ data_get($appointment, 'patient_name', '-') }}</td>
                                                                <td>{{ data_get($appointment, 'doctor_name', '-') }}</td>
                                                                <td>{{ data_get($appointment, 'mobile', '-') }}</td>
                                                                <td>{{ data_get($appointment, 'appointment_date', '-') }}
                                                                </td>
                                                                <td>{{ data_get($appointment, 'appointment_time', '-') }}
                                                                </td>
                                                                <td><span
                                                                        class="sd-status">{{ data_get($appointment, 'appointment_confirm', '-') }}</span>
                                                                </td>
                                                                <td><a class="sd-outline-btn"
                                                                        href="{{ route('patient_appointment.today') }}">View
                                                                        Details</a></td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td class="sd-empty" colspan="8"><i
                                                                        class="ri-calendar-event-line d-block mb-2"
                                                                        style="font-size:27px"></i>No Appointments for Today
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <footer class="footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <script>
                            document.write(new Date().getFullYear())
                        </script> © {{ env('APP_NAME') }}
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <!-- Include Chart.js once, only if your existing layout does not already load it. -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Chart === 'undefined') return;
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            // Load month-wise values returned by HomeController.
            const patients = @json($monthlyPatients ?? array_fill(0, 12, 0));
            const revenue = @json($monthlyRevenue ?? array_fill(0, 12, 0));
            const baseOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#71869B'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#EDF2F7'
                        },
                        ticks: {
                            color: '#71869B'
                        }
                    }
                }
            };
            const pc = document.getElementById('salexoPatientsChart');
            if (pc) new Chart(pc, {
                type: 'bar',
                data: {
                    labels: months,
                    datasets: [{
                        data: patients,
                        backgroundColor: '#609EC2',
                        hoverBackgroundColor: '#203D69',
                        borderRadius: 6,
                        maxBarThickness: 29
                    }]
                },
                options: {
                    ...baseOptions,
                    scales: {
                        ...baseOptions.scales,
                        y: {
                            ...baseOptions.scales.y,
                            ticks: {
                                ...baseOptions.scales.y.ticks,
                                precision: 0
                            }
                        }
                    }
                }
            });
            const rc = document.getElementById('salexoRevenueChart');
            if (rc) new Chart(rc, {
                type: 'line',
                data: {
                    labels: months,
                    datasets: [{
                        data: revenue,
                        borderColor: '#203D69',
                        backgroundColor: 'rgba(96,158,194,.13)',
                        fill: true,
                        tension: .35,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#609EC2',
                        borderWidth: 3
                    }]
                },
                options: {
                    ...baseOptions,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: ctx => '₹' + Number(ctx.parsed.y).toLocaleString('en-IN')
                            }
                        }
                    },
                    scales: {
                        ...baseOptions.scales,
                        y: {
                            ...baseOptions.scales.y,
                            ticks: {
                                color: '#71869B',
                                callback: value => '₹' + Number(value).toLocaleString('en-IN')
                            }
                        }
                    }
                }
            });
        });
    </script>
@endsection
