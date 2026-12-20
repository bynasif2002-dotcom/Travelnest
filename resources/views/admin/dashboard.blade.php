{{-- Use the shared admin layout for navigation and styles. --}}
@extends('layouts.admin')

{{-- Browser tab title. --}}
@section('title', 'Dashboard')
{{-- Admin header title. --}}
@section('page-title', 'Dashboard')

@section('content')
    <!-- Summary KPI cards for a quick admin overview. -->
    <div class="row g-4 mb-4 dashboard-kpi-row">
        <!-- Revenue -->
        <div class="col-md-6 col-xl-3">
            <div class="tn-card stat-card animate-in animate-in-delay-1">
                <div class="stat-card-top">
                    <div class="stat-icon green dashboard-stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <span class="stat-badge positive">Net received</span>
                </div>
                <div class="stat-value">{{ config('app.currency', 'BDT') }} {{ number_format($revenueTotal, 2) }}</div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>
        <!-- Bookings -->
        <div class="col-md-6 col-xl-3">
            <div class="tn-card stat-card animate-in animate-in-delay-2">
                <div class="stat-card-top">
                    <div class="stat-icon primary dashboard-stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <span class="stat-badge positive">Pending + confirmed</span>
                </div>
                <div class="stat-value">{{ number_format($activeBookings) }}</div>
                <div class="stat-label">Active Bookings</div>
            </div>
        </div>
        <!-- Agencies -->
        <div class="col-md-6 col-xl-3">
            <div class="tn-card stat-card animate-in animate-in-delay-3">
                <div class="stat-card-top">
                    <div class="stat-icon secondary dashboard-stat-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <span class="stat-badge positive">All statuses</span>
                </div>
                <div class="stat-value">{{ number_format($registeredAgencies) }}</div>
                <div class="stat-label">Registered Agencies</div>
            </div>
        </div>
        <!-- Users -->
        <div class="col-md-6 col-xl-3">
            <div class="tn-card stat-card animate-in animate-in-delay-4">
                <div class="stat-card-top">
                    <div class="stat-icon purple dashboard-stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <span class="stat-badge positive">Customer accounts</span>
                </div>
                <div class="stat-value">{{ number_format($totalUsers) }}</div>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
    </div>

    @if (auth()->user()->hasAdminPermission('admin.users.manage'))
        <div class="tn-card-static p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div>
                    <h3 class="mb-1">User module</h3>
                    <p class="text-muted-tn mb-0">Manage every TravelNest account type from one module.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.users') }}" class="btn-outline-tn">
                        <i class="fas fa-users me-1"></i> Open User Module
                    </a>
                    <a href="{{ route('admin.users', ['create' => 1]) }}" class="btn-primary-tn">
                        <i class="fas fa-plus me-1"></i> Add User
                    </a>
                </div>
            </div>
            <div class="row g-3">
                @foreach ([
                    ['admin', 'Admin', 'Full platform administration', 'fa-user-shield'],
                    ['agency', 'Agency', 'Travel partner account', 'fa-building'],
                    ['customer', 'Customer / General User', 'Booking and travel account', 'fa-user'],
                    ['super_admin', 'Super Admin', 'Highest platform control', 'fa-crown'],
                ] as [$role, $label, $description, $icon])
                    @php
                        $count = $role === 'customer'
                            ? $userRoleCounts->get('customer', 0) + $userRoleCounts->get('user', 0)
                            : $userRoleCounts->get($role, 0);
                    @endphp
                    <div class="col-sm-6 col-xl-3">
                        <div class="p-3 rounded-3" style="background:#f8faf9;border:1px solid #e8e2d6;">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon purple dashboard-stat-icon" style="width:42px;height:42px;">
                                    <i class="fas {{ $icon }}"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-baseline gap-2">
                                        <strong style="font-size:1.25rem;">{{ number_format($count) }}</strong>
                                        <span style="font-weight:600;">{{ $label }}</span>
                                    </div>
                                    <div class="text-muted-tn" style="font-size:0.82rem;">{{ $description }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Charts summarize stored payment and booking records. -->
    <div class="row g-4 mb-4">
        <!-- Revenue Trend -->
        <div class="col-lg-4">
            <div class="tn-card-static">
                <div class="chart-card-header">
                    <h3 class="chart-card-title">Revenue Trend</h3>
                    <p class="chart-card-subtitle">Net revenue for the last seven months</p>
                </div>
                <div class="chart-area">
                    <canvas id="revenueTrendChart"></canvas>
                </div>
            </div>
        </div>
        <!-- Bookings by Category -->
        <div class="col-lg-4">
            <div class="tn-card-static">
                <div class="chart-card-header">
                    <h3 class="chart-card-title">Bookings by Category</h3>
                    <p class="chart-card-subtitle">Bookings grouped by package category</p>
                </div>
                <div class="chart-area">
                    <canvas id="bookingsCategoryChart"></canvas>
                </div>
            </div>
        </div>
        <!-- Weekly Trends -->
        <div class="col-lg-4">
            <div class="tn-card-static">
                <div class="chart-card-header">
                    <h3 class="chart-card-title">Weekly Trends</h3>
                    <p class="chart-card-subtitle">Bookings created over the last seven days</p>
                </div>
                <div class="chart-area">
                    <canvas id="weeklyTrendsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const revenueTrendLabels = @json($revenueTrendLabels);
            const revenueTrend = @json($revenueTrend);
            const bookingCategoryLabels = @json($bookingCategoryLabels);
            const bookingCategoryCounts = @json($bookingCategoryCounts);
            const categoryPalette = ['#2d8a7a', '#d4a030', '#8b5cf6', '#ec4899'];
            const weeklyTrendLabels = @json($weeklyTrendLabels);
            const weeklyBookingTrend = @json($weeklyBookingTrend);
            const currency = @json(config('app.currency', 'BDT'));

            const revenueCtx = document.getElementById('revenueTrendChart').getContext('2d');
            const revenueGradient = revenueCtx.createLinearGradient(0, 0, 0, 200);
            revenueGradient.addColorStop(0, 'rgba(45, 138, 122, 0.15)');
            revenueGradient.addColorStop(1, 'rgba(45, 138, 122, 0)');

            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: revenueTrendLabels,
                    datasets: [{
                        label: 'Revenue',
                        data: revenueTrend,
                        borderColor: '#2d8a7a',
                        backgroundColor: revenueGradient,
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#2d8a7a',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#1a2e35',
                            titleFont: {
                                family: 'Space Grotesk'
                            },
                            bodyFont: {
                                family: 'DM Sans'
                            },
                            cornerRadius: 8,
                            padding: 12,
                            callbacks: {
                                label: function(ctx) {
                                    return currency + ' ' + ctx.parsed.y.toLocaleString();
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#6b7b80',
                                font: {
                                    size: 11
                                }
                            }
                        },
                        y: {
                            grid: {
                                color: 'rgba(232,226,214,0.5)'
                            },
                            ticks: {
                                color: '#6b7b80',
                                font: {
                                    size: 11
                                },
                                callback: function(val) {
                                    return currency + ' ' + (val / 1000) + 'K';
                                }
                            }
                        }
                    }
                }
            });

            // Bookings by Category — doughnut chart for category split.
            const doughnutCtx = document.getElementById('bookingsCategoryChart').getContext('2d');
            const doughnutChart = new Chart(doughnutCtx, {
                type: 'doughnut',
                data: {
                    labels: bookingCategoryLabels,
                    datasets: [{
                        data: bookingCategoryCounts,
                        backgroundColor: bookingCategoryCounts.map((_, index) =>
                            categoryPalette[index % categoryPalette.length]
                        ),
                        borderWidth: 0,
                        hoverOffset: 8,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 16,
                                usePointStyle: true,
                                pointStyle: 'circle',
                                font: {
                                    family: 'DM Sans',
                                    size: 12
                                },
                                color: '#6b7b80'
                            }
                        },
                        tooltip: {
                            backgroundColor: '#1a2e35',
                            cornerRadius: 8,
                            padding: 12,
                            bodyFont: {
                                family: 'DM Sans'
                            },
                        }
                    }
                },
                plugins: [{
                    id: 'centerText',
                    beforeDraw: function(chart) {
                        const {
                            width,
                            height,
                            ctx
                        } = chart;
                        ctx.save();
                        ctx.font = '700 20px Space Grotesk';
                        ctx.fillStyle = '#1a2e35';
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        const totalBookings = bookingCategoryCounts.reduce((sum, count) => sum + Number(count), 0);
                        ctx.fillText(totalBookings.toLocaleString(), width / 2, height / 2 - 8);
                        ctx.font = '400 12px DM Sans';
                        ctx.fillStyle = '#6b7b80';
                        ctx.fillText('Total', width / 2, height / 2 + 12);
                        ctx.restore();
                    }
                }]
            });

            // Weekly Trends — bar chart for week-to-date bookings.
            const barCtx = document.getElementById('weeklyTrendsChart').getContext('2d');
            new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: weeklyTrendLabels,
                    datasets: [{
                        label: 'Bookings',
                        data: weeklyBookingTrend,
                        backgroundColor: 'rgba(45, 138, 122, 0.8)',
                        hoverBackgroundColor: '#2d8a7a',
                        borderRadius: 6,
                        borderSkipped: false,
                        maxBarThickness: 32,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#1a2e35',
                            cornerRadius: 8,
                            padding: 12,
                            bodyFont: {
                                family: 'DM Sans'
                            },
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#6b7b80',
                                font: {
                                    size: 11
                                }
                            }
                        },
                        y: {
                            grid: {
                                color: 'rgba(232,226,214,0.5)'
                            },
                            ticks: {
                                color: '#6b7b80',
                                font: {
                                    size: 11
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
@endsection
