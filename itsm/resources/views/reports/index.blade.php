@extends('layouts.app')
@section('title', 'Reports & Analytics')

@section('content')
<!-- Page Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Reports & Analytics</h1>
        <p class="text-sm text-gray-500 mt-1">Monitor IT team performance and service metrics comprehensively.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('export.tickets.excel', request()->query()) }}" class="inline-flex items-center gap-2 px-3 py-2 border border-gray-200 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-50 transition">
            <i class="fas fa-file-excel text-green-600"></i> Excel
        </a>
        <a href="{{ route('export.tickets.pdf', request()->query()) }}" class="inline-flex items-center gap-2 px-3 py-2 border border-gray-200 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-50 transition">
            <i class="fas fa-file-pdf text-red-500"></i> PDF
        </a>
    </div>
</div>

<!-- Report Type Tabs -->
<div class="bg-white rounded-xl border border-gray-100 p-2 mb-6">
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('reports.index', array_merge(request()->except('report_tab'), ['report_tab' => 'all'])) }}" 
           class="px-4 py-2.5 rounded-lg text-sm font-medium transition flex items-center gap-2 {{ $reportTab == 'all' ? 'bg-brand-500 text-white shadow-sm' : 'bg-gray-50 text-gray-600 hover:bg-gray-100' }}">
            <i class="fas fa-chart-pie"></i> All Reports
        </a>
        <a href="{{ route('reports.index', array_merge(request()->except('report_tab'), ['report_tab' => 'internal'])) }}" 
           class="px-4 py-2.5 rounded-lg text-sm font-medium transition flex items-center gap-2 {{ $reportTab == 'internal' ? 'bg-blue-600 text-white shadow-sm' : 'bg-gray-50 text-gray-600 hover:bg-gray-100' }}">
            <i class="fas fa-users"></i> Internal Team
        </a>
        <a href="{{ route('reports.index', array_merge(request()->except('report_tab'), ['report_tab' => 'vendor'])) }}" 
           class="px-4 py-2.5 rounded-lg text-sm font-medium transition flex items-center gap-2 {{ $reportTab == 'vendor' ? 'bg-purple-600 text-white shadow-sm' : 'bg-gray-50 text-gray-600 hover:bg-gray-100' }}">
            <i class="fas fa-building"></i> Vendor
        </a>
    </div>
</div>

<!-- Filters Section -->
<div class="bg-white rounded-xl border border-gray-100 p-4 mb-6">
    <form method="GET" action="{{ route('reports.index') }}" id="filterForm">
        <input type="hidden" name="report_tab" value="{{ $reportTab }}">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Period</label>
                <div class="flex flex-wrap gap-1">
                    @foreach(['week' => 'Week', 'month' => 'Month', 'quarter' => 'Quarter', 'year' => 'Year'] as $key => $label)
                    <button type="button" onclick="setPeriod('{{ $key }}')" class="px-3 py-1.5 rounded-lg text-sm font-medium transition {{ $period == $key ? 'bg-brand-500 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <input type="hidden" name="period" id="periodInput" value="{{ $period }}">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Company</label>
                <select name="company_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
                    <option value="">All Companies</option>
                    @foreach($companies as $company)
                    <option value="{{ $company->id }}" {{ $companyId == $company->id ? 'selected' : '' }}>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Location</label>
                <select name="location_type" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
                    <option value="">All Locations</option>
                    <option value="office" {{ $locationType == 'office' ? 'selected' : '' }}>🏢 Office</option>
                    <option value="vessel" {{ $locationType == 'vessel' ? 'selected' : '' }}>🚢 Vessel</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Technician</label>
                <select name="technician_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
                    <option value="">All Technicians</option>
                    @foreach($technicians as $tech)
                    <option value="{{ $tech->id }}" {{ $technicianId == $tech->id ? 'selected' : '' }}>{{ $tech->name }}</option>
                    @endforeach
                </select>
            </div>
            @if($reportTab != 'internal')
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Vendor</label>
                <select name="vendor_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
                    <option value="">All Vendors</option>
                    @foreach($vendors as $vendor)
                    <option value="{{ $vendor->id }}" {{ $vendorId == $vendor->id ? 'selected' : '' }}>{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Date Range</label>
                <div class="flex gap-1">
                    <input type="date" name="start_date" value="{{ $customStart }}" class="w-full border border-gray-200 rounded-lg px-2 py-2 text-xs" onchange="this.form.submit()">
                    <input type="date" name="end_date" value="{{ $customEnd }}" class="w-full border border-gray-200 rounded-lg px-2 py-2 text-xs" onchange="this.form.submit()">
                </div>
            </div>
        </div>
        @if($companyId || $locationType || $technicianId || $vendorId || $customStart)
        <div class="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between">
            <span class="text-xs text-gray-500">Filters active</span>
            <a href="{{ route('reports.index', ['report_tab' => $reportTab]) }}" class="text-xs text-red-600 hover:text-red-700 font-medium"><i class="fas fa-times mr-1"></i>Clear</a>
        </div>
        @endif
    </form>
</div>

<!-- Stats Grid -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 p-5">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-ticket-alt text-blue-600"></i>
            </div>
            @if(isset($statsComparison['total_tickets']) && $statsComparison['total_tickets']['change'] != 0)
            <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $statsComparison['total_tickets']['trend'] == 'up' ? 'bg-blue-50 text-blue-600' : 'bg-gray-50 text-gray-600' }}">
                {{ $statsComparison['total_tickets']['trend'] == 'up' ? '↑' : '↓' }} {{ abs($statsComparison['total_tickets']['change']) }}%
            </span>
            @endif
        </div>
        <p class="text-2xl font-bold text-gray-900">{{ number_format($stats['total_tickets']) }}</p>
        <p class="text-xs text-gray-500 mt-1">Total Tickets</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-5">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-check-circle text-green-600"></i>
            </div>
        </div>
        <p class="text-2xl font-bold text-green-600">{{ number_format($stats['resolved_tickets']) }}</p>
        <p class="text-xs text-gray-500 mt-1">Resolved</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-5">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 bg-amber-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-folder-open text-amber-600"></i>
            </div>
        </div>
        <p class="text-2xl font-bold text-amber-600">{{ number_format($stats['open_tickets']) }}</p>
        <p class="text-xs text-gray-500 mt-1">Open</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-5">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 bg-red-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-exclamation-triangle text-red-600"></i>
            </div>
        </div>
        <p class="text-2xl font-bold text-red-600">{{ number_format($stats['overdue_tickets']) }}</p>
        <p class="text-xs text-gray-500 mt-1">Overdue</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-5">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 bg-emerald-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-shield-alt text-emerald-600"></i>
            </div>
        </div>
        <p class="text-2xl font-bold {{ $stats['sla_compliance'] >= 90 ? 'text-emerald-600' : ($stats['sla_compliance'] >= 70 ? 'text-amber-600' : 'text-red-600') }}">{{ $stats['sla_compliance'] }}%</p>
        <p class="text-xs text-gray-500 mt-1">SLA Compliance</p>
    </div>
</div>

<!-- Secondary Stats -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 p-4">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-indigo-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-clock text-indigo-600 text-xs"></i>
            </div>
            <div>
                <p class="text-lg font-bold text-gray-900">{{ $stats['avg_resolution_time'] }}<span class="text-xs text-gray-400 ml-0.5">min</span></p>
                <p class="text-xs text-gray-500">Avg Resolution</p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-4">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-amber-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-star text-amber-500 text-xs"></i>
            </div>
            <div>
                <p class="text-lg font-bold text-gray-900">{{ $stats['avg_rating'] }}<span class="text-xs text-gray-400 ml-0.5">/5</span></p>
                <p class="text-xs text-gray-500">Avg Rating</p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-4">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-sky-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-bolt text-sky-600 text-xs"></i>
            </div>
            <div>
                <p class="text-lg font-bold text-gray-900">{{ $stats['first_response_avg'] }}<span class="text-xs text-gray-400 ml-0.5">min</span></p>
                <p class="text-xs text-gray-500">1st Response</p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-4">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-purple-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-percentage text-purple-600 text-xs"></i>
            </div>
            <div>
                <p class="text-lg font-bold text-gray-900">{{ $stats['resolution_rate'] }}%</p>
                <p class="text-xs text-gray-500">Resolution Rate</p>
            </div>
        </div>
    </div>
</div>

<!-- Internal vs Vendor Comparison (Only on All tab) -->
@if($reportTab == 'all' && $comparisonData)
<div class="bg-white rounded-xl border border-gray-100 p-6 mb-6">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="font-semibold text-gray-900">Internal vs Vendor Comparison</h3>
            <p class="text-xs text-gray-500 mt-1">Performance comparison between internal team and vendors</p>
        </div>
        <div class="flex items-center gap-4 text-xs">
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-blue-500"></span> Internal</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-purple-500"></span> Vendor</span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-100">
                    <th class="text-left py-3 px-4 font-semibold text-gray-600">Metric</th>
                    <th class="text-center py-3 px-4 font-semibold text-blue-600 bg-blue-50/50"><i class="fas fa-users mr-1"></i> Internal</th>
                    <th class="text-center py-3 px-4 font-semibold text-purple-600 bg-purple-50/50"><i class="fas fa-building mr-1"></i> Vendor</th>
                    <th class="text-center py-3 px-4 font-semibold text-gray-600">Difference</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @php
                    $metrics = [
                        ['key' => 'total_tickets', 'label' => 'Total Tickets', 'icon' => 'fa-ticket-alt', 'suffix' => '', 'lower_better' => false],
                        ['key' => 'resolved_tickets', 'label' => 'Resolved Tickets', 'icon' => 'fa-check-circle', 'suffix' => '', 'lower_better' => false],
                        ['key' => 'open_tickets', 'label' => 'Open Tickets', 'icon' => 'fa-folder-open', 'suffix' => '', 'lower_better' => true],
                        ['key' => 'overdue_tickets', 'label' => 'Overdue Tickets', 'icon' => 'fa-exclamation-triangle', 'suffix' => '', 'lower_better' => true],
                        ['key' => 'sla_compliance', 'label' => 'SLA Compliance', 'icon' => 'fa-shield-alt', 'suffix' => '%', 'lower_better' => false],
                        ['key' => 'avg_resolution_time', 'label' => 'Avg Resolution Time', 'icon' => 'fa-clock', 'suffix' => ' min', 'lower_better' => true],
                        ['key' => 'first_response_avg', 'label' => 'Avg 1st Response', 'icon' => 'fa-bolt', 'suffix' => ' min', 'lower_better' => true],
                        ['key' => 'resolution_rate', 'label' => 'Resolution Rate', 'icon' => 'fa-percentage', 'suffix' => '%', 'lower_better' => false],
                    ];
                @endphp
                @foreach($metrics as $m)
                @php
                    $intVal = $comparisonData['internal'][$m['key']] ?? 0;
                    $venVal = $comparisonData['vendor'][$m['key']] ?? 0;
                    $diff = $intVal - $venVal;
                    $isBetter = $m['lower_better'] ? $diff < 0 : $diff > 0;
                    $isWorse = $m['lower_better'] ? $diff > 0 : $diff < 0;
                @endphp
                <tr class="hover:bg-gray-50/50">
                    <td class="py-3 px-4 text-gray-700"><i class="fas {{ $m['icon'] }} text-gray-400 mr-2"></i>{{ $m['label'] }}</td>
                    <td class="py-3 px-4 text-center font-semibold text-blue-700 bg-blue-50/30">{{ number_format($intVal, $m['suffix'] == '%' ? 1 : 0) }}{{ $m['suffix'] }}</td>
                    <td class="py-3 px-4 text-center font-semibold text-purple-700 bg-purple-50/30">{{ number_format($venVal, $m['suffix'] == '%' ? 1 : 0) }}{{ $m['suffix'] }}</td>
                    <td class="py-3 px-4 text-center">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $isBetter ? 'bg-blue-100 text-blue-700' : ($isWorse ? 'bg-purple-100 text-purple-700' : 'bg-gray-100 text-gray-600') }}">
                            {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, $m['suffix'] == '%' ? 1 : 0) }}{{ $m['suffix'] }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- Charts Row 1: Trend & Category -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">Ticket Trend</h3>
        <p class="text-xs text-gray-500 mb-4">Daily ticket count for this period</p>
        <canvas id="trendChart" height="120"></canvas>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">Category Distribution</h3>
        <p class="text-xs text-gray-500 mb-4">Tickets by category</p>
        @if($byCategory->count() > 0)
        <canvas id="categoryChart" height="200"></canvas>
        @else
        <div class="flex items-center justify-center h-48 text-gray-400 text-sm">No category data yet</div>
        @endif
    </div>
</div>

<!-- Charts Row 2: Priority & Status -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">Priority Distribution</h3>
        <p class="text-xs text-gray-500 mb-4">Tickets by priority level</p>
        @if($byPriority->count() > 0)
        <canvas id="priorityChart" height="150"></canvas>
        @else
        <div class="flex items-center justify-center h-32 text-gray-400 text-sm">No priority data yet</div>
        @endif
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">Status Distribution</h3>
        <p class="text-xs text-gray-500 mb-4">Tickets by current status</p>
        @if($byStatus->count() > 0)
        <canvas id="statusChart" height="150"></canvas>
        @else
        <div class="flex items-center justify-center h-32 text-gray-400 text-sm">No status data yet</div>
        @endif
    </div>
</div>

<!-- Charts Row 3: Company & Peak Hours -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">Tickets by Company</h3>
        <p class="text-xs text-gray-500 mb-4">Distribution across companies</p>
        @if($byCompany->count() > 0)
        <div class="space-y-3">
            @foreach($byCompany as $company)
            <div>
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-700">{{ $company->company_name }}</span>
                    <span class="font-medium">{{ $company->count }} <span class="text-gray-400 text-xs">({{ $company->resolved_count }} resolved)</span></span>
                </div>
                <div class="w-full bg-gray-100 rounded-full h-2">
                    <div class="bg-brand-500 h-2 rounded-full" style="width: {{ $byCompany->max('count') > 0 ? ($company->count / $byCompany->max('count')) * 100 : 0 }}%"></div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="flex items-center justify-center h-32 text-gray-400 text-sm">No company data yet</div>
        @endif
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">Peak Hours</h3>
        <p class="text-xs text-gray-500 mb-4">Ticket submission by hour of day</p>
        @if($peakHours->count() > 0)
        <canvas id="peakHoursChart" height="150"></canvas>
        @else
        <div class="flex items-center justify-center h-32 text-gray-400 text-sm">No peak hours data yet</div>
        @endif
    </div>
</div>

<!-- Tables Row: Top Requesters & Vessel Performance -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">Top Requesters</h3>
        <p class="text-xs text-gray-500 mb-4">Users with most ticket submissions</p>
        @if($topRequesters->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b border-gray-100">
                    <th class="text-left py-2 text-xs font-semibold text-gray-500">User</th>
                    <th class="text-center py-2 text-xs font-semibold text-gray-500">Tickets</th>
                    <th class="text-center py-2 text-xs font-semibold text-gray-500">Resolved</th>
                </tr></thead>
                <tbody>
                @foreach($topRequesters as $requester)
                <tr class="border-b border-gray-50">
                    <td class="py-2"><p class="font-medium text-gray-800">{{ $requester->full_name ?? $requester->name }}</p><p class="text-xs text-gray-400">{{ $requester->company_name ?? $requester->department }}</p></td>
                    <td class="text-center py-2 font-semibold text-gray-700">{{ $requester->ticket_count }}</td>
                    <td class="text-center py-2 text-green-600">{{ $requester->resolved_count }}</td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="flex items-center justify-center h-32 text-gray-400 text-sm">No requester data yet</div>
        @endif
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">Vessel Performance</h3>
        <p class="text-xs text-gray-500 mb-4">Tickets from vessels (Off-Shore)</p>
        @if($vesselPerformance->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead><tr class="border-b border-gray-100">
                    <th class="text-left py-2 text-xs font-semibold text-gray-500">Vessel</th>
                    <th class="text-center py-2 text-xs font-semibold text-gray-500">Tickets</th>
                    <th class="text-center py-2 text-xs font-semibold text-gray-500">Resolved</th>
                    <th class="text-center py-2 text-xs font-semibold text-gray-500">Breach</th>
                </tr></thead>
                <tbody>
                @foreach($vesselPerformance as $vessel)
                <tr class="border-b border-gray-50">
                    <td class="py-2 font-medium text-gray-800">{{ $vessel->vessel_name }}</td>
                    <td class="text-center py-2 font-semibold text-gray-700">{{ $vessel->ticket_count }}</td>
                    <td class="text-center py-2 text-green-600">{{ $vessel->resolved_count }}</td>
                    <td class="text-center py-2 {{ $vessel->sla_breach_count > 0 ? 'text-red-600' : 'text-gray-400' }}">{{ $vessel->sla_breach_count }}</td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="flex items-center justify-center h-32 text-gray-400 text-sm">No vessel data yet</div>
        @endif
    </div>
</div>

<!-- Common Issues & SLA Breaches -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">Most Common Issues</h3>
        <p class="text-xs text-gray-500 mb-4">Frequently reported categories</p>
        @if($commonIssues->count() > 0)
        <div class="space-y-2">
            @foreach($commonIssues as $issue)
            <div class="flex items-center justify-between py-2 border-b border-gray-50">
                <div>
                    <p class="text-sm font-medium text-gray-800">{{ $issue->category_name }}</p>
                    @if($issue->sub_category_name)<p class="text-xs text-gray-400">{{ $issue->sub_category_name }}</p>@endif
                </div>
                <span class="px-2 py-1 bg-gray-100 text-gray-700 text-xs font-semibold rounded">{{ $issue->count }}</span>
            </div>
            @endforeach
        </div>
        @else
        <div class="flex items-center justify-center h-32 text-gray-400 text-sm">No issue data yet</div>
        @endif
    </div>
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-1">SLA Breaches</h3>
        <p class="text-xs text-gray-500 mb-4">Tickets that exceeded SLA</p>
        @if($slaBreaches->count() > 0)
        <div class="space-y-2">
            @foreach($slaBreaches as $breach)
            <div class="flex items-center justify-between py-2 border-b border-gray-50">
                <div>
                    <p class="text-sm font-medium text-gray-800">{{ Str::limit($breach->title, 35) }}</p>
                    <p class="text-xs text-gray-400">{{ $breach->ticket_number }} • {{ $breach->requester?->name }}</p>
                </div>
                <span class="px-2 py-1 bg-red-50 text-red-600 text-xs font-semibold rounded">{{ $breach->priority?->name ?? 'N/A' }}</span>
            </div>
            @endforeach
        </div>
        @else
        <div class="flex items-center justify-center h-32 text-green-500 text-sm"><i class="fas fa-check-circle mr-2"></i>No SLA breaches</div>
        @endif
    </div>
</div>

<!-- Technician Performance Table -->
<div class="bg-white rounded-xl border border-gray-100 overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-900">Technician Performance</h3>
        <p class="text-xs text-gray-500 mt-1">Detailed metrics for each technician</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Technician</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Resolved</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Rating</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Response</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Resolution</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Professional</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Avg Time</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($techPerformance as $tech)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-brand-100 flex items-center justify-center text-brand-600 text-sm font-bold">{{ strtoupper(substr($tech->name, 0, 1)) }}</div>
                            <div><p class="font-medium text-gray-800">{{ $tech->name }}</p><p class="text-xs text-gray-400">{{ $tech->total_assigned ?? 0 }} assigned</p></div>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-center"><span class="px-2 py-1 bg-green-50 text-green-700 text-sm font-semibold rounded">{{ $tech->resolved_count }}</span></td>
                    <td class="px-6 py-4 text-center">
                        <div class="flex items-center justify-center gap-1">
                            <i class="fas fa-star text-amber-400 text-xs"></i>
                            <span class="font-semibold text-gray-800">{{ number_format($tech->avg_rating ?? 0, 1) }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-center">
                        @php $val = $tech->avg_response ?? 0; @endphp
                        <div class="flex items-center justify-center gap-1">
                            <div class="w-12 bg-gray-100 rounded-full h-1.5"><div class="h-1.5 rounded-full bg-blue-500" style="width:{{ ($val/5)*100 }}%"></div></div>
                            <span class="text-xs text-gray-600">{{ number_format($val, 1) }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-center">
                        @php $val = $tech->avg_resolution ?? 0; @endphp
                        <div class="flex items-center justify-center gap-1">
                            <div class="w-12 bg-gray-100 rounded-full h-1.5"><div class="h-1.5 rounded-full bg-green-500" style="width:{{ ($val/5)*100 }}%"></div></div>
                            <span class="text-xs text-gray-600">{{ number_format($val, 1) }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-center">
                        @php $val = $tech->avg_professionalism ?? 0; @endphp
                        <div class="flex items-center justify-center gap-1">
                            <div class="w-12 bg-gray-100 rounded-full h-1.5"><div class="h-1.5 rounded-full bg-purple-500" style="width:{{ ($val/5)*100 }}%"></div></div>
                            <span class="text-xs text-gray-600">{{ number_format($val, 1) }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-center"><span class="text-sm text-gray-700">{{ round($tech->avg_resolution_time ?? 0) }}<span class="text-xs text-gray-400 ml-0.5">min</span></span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center">
                        <div class="flex flex-col items-center text-gray-400">
                            <i class="fas fa-chart-bar text-3xl mb-2"></i>
                            <p class="text-sm font-medium">No performance data yet</p>
                            <p class="text-xs mt-1">Data will appear once tickets have been resolved and rated</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function setPeriod(period) {
    document.getElementById('periodInput').value = period;
    document.getElementById('filterForm').submit();
}

// Trend Chart
const trendCtx = document.getElementById('trendChart');
if (trendCtx) {
    new Chart(trendCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($dailyTrend->pluck('date')->map(fn($d) => \Carbon\Carbon::parse($d)->format('d M'))) !!},
            datasets: [{
                label: 'Tickets',
                data: {!! json_encode($dailyTrend->pluck('count')) !!},
                backgroundColor: 'rgba(37, 99, 235, 0.15)',
                borderColor: '#2563eb',
                borderWidth: 1.5,
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { stepSize: 1 } },
                x: { grid: { display: false } }
            }
        }
    });
}

// Category Chart
@if($byCategory->count() > 0)
const catCtx = document.getElementById('categoryChart');
if (catCtx) {
    new Chart(catCtx, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($byCategory->pluck('name')) !!},
            datasets: [{
                data: {!! json_encode($byCategory->pluck('count')) !!},
                backgroundColor: {!! json_encode($byCategory->pluck('color')->map(fn($c) => $c ?? '#6B7280')) !!},
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } } }
        }
    });
}
@endif

// Priority Chart
@if($byPriority->count() > 0)
const priCtx = document.getElementById('priorityChart');
if (priCtx) {
    new Chart(priCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($byPriority->pluck('name')) !!},
            datasets: [{
                data: {!! json_encode($byPriority->pluck('count')) !!},
                backgroundColor: {!! json_encode($byPriority->pluck('color')->map(fn($c) => $c ?? '#6B7280')) !!},
                borderRadius: 6,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, grid: { color: '#f1f5f9' } }, y: { grid: { display: false } } }
        }
    });
}
@endif

// Status Chart
@if($byStatus->count() > 0)
const statCtx = document.getElementById('statusChart');
if (statCtx) {
    new Chart(statCtx, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($byStatus->pluck('label')) !!},
            datasets: [{
                data: {!! json_encode($byStatus->pluck('count')) !!},
                backgroundColor: {!! json_encode($byStatus->pluck('color')) !!},
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } } }
        }
    });
}
@endif

// Peak Hours Chart
@if($peakHours->count() > 0)
const peakCtx = document.getElementById('peakHoursChart');
if (peakCtx) {
    const hours = Array.from({length: 24}, (_, i) => i.toString().padStart(2, '0') + ':00');
    const peakData = {!! json_encode($peakHours) !!};
    const data = hours.map((_, i) => peakData[i]?.count ?? 0);
    new Chart(peakCtx, {
        type: 'bar',
        data: {
            labels: hours,
            datasets: [{
                data: data,
                backgroundColor: 'rgba(14, 165, 233, 0.3)',
                borderColor: '#0ea5e9',
                borderWidth: 1,
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false }, ticks: { maxRotation: 45 } }
            }
        }
    });
}
@endif
</script>
@endpush
