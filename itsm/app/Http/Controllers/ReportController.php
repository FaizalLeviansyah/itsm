<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketRating;
use App\Models\User;
use App\Models\Company;
use App\Models\Category;
use App\Models\Priority;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // Filter parameters
        $period = $request->get('period', 'month');
        $companyId = $request->get('company_id');
        $locationType = $request->get('location_type'); // office, vessel, all
        $technicianId = $request->get('technician_id');
        $vendorId = $request->get('vendor_id');
        $customStart = $request->get('start_date');
        $customEnd = $request->get('end_date');
        $reportTab = $request->get('report_tab', 'all'); // all, internal, vendor

        // Calculate date range
        if ($customStart && $customEnd) {
            $startDate = Carbon::parse($customStart)->startOfDay();
            $endDate = Carbon::parse($customEnd)->endOfDay();
            $period = 'custom';
        } else {
            $startDate = match ($period) {
                'week' => now()->startOfWeek(),
                'month' => now()->startOfMonth(),
                'quarter' => now()->startOfQuarter(),
                'year' => now()->startOfYear(),
                default => now()->startOfMonth(),
            };
            $endDate = now()->endOfDay();
        }

        // Previous period for comparison
        $periodDays = $startDate->diffInDays($endDate);
        $prevStartDate = $startDate->copy()->subDays($periodDays + 1);
        $prevEndDate = $startDate->copy()->subDay();

        // Base query builder with filters
        $baseQuery = Ticket::query()
            ->when($companyId, fn($q) => $q->where('tickets.company_id', $companyId))
            ->when($locationType === 'vessel', fn($q) => $q->whereNotNull('tickets.vessel_name')->where('tickets.vessel_name', '!=', ''))
            ->when($locationType === 'office', fn($q) => $q->where(function($q) {
                $q->whereNull('tickets.vessel_name')->orWhere('tickets.vessel_name', '');
            }))
            ->when($technicianId, fn($q) => $q->where('tickets.assigned_to', $technicianId))
            ->when($vendorId, fn($q) => $q->where('tickets.vendor_id', $vendorId));

        // Apply report tab filter (Internal vs Vendor)
        $filteredQuery = $baseQuery->clone();
        if ($reportTab === 'internal') {
            $filteredQuery = $filteredQuery->whereNull('tickets.vendor_id');
        } elseif ($reportTab === 'vendor') {
            $filteredQuery = $filteredQuery->whereNotNull('tickets.vendor_id');
        }

        // Summary stats for current tab
        $stats = $this->calculateStats($filteredQuery->clone(), $startDate, $endDate);
        $prevStats = $this->calculateStats($filteredQuery->clone(), $prevStartDate, $prevEndDate);
        $statsComparison = $this->calculateComparison($stats, $prevStats);

        // Calculate comparison stats (Internal vs Vendor) for "All" tab
        $comparisonData = null;
        if ($reportTab === 'all') {
            $internalQuery = $baseQuery->clone()->whereNull('tickets.vendor_id');
            $vendorQuery = $baseQuery->clone()->whereNotNull('tickets.vendor_id');
            
            $comparisonData = [
                'internal' => $this->calculateStats($internalQuery, $startDate, $endDate),
                'vendor' => $this->calculateStats($vendorQuery, $startDate, $endDate),
            ];
        }

        // Get all report data based on filtered query
        $techPerformance = $this->getTechnicianPerformance($startDate, $endDate, $companyId, $locationType, $reportTab);
        $byCategory = $this->getTicketsByCategory($filteredQuery->clone(), $startDate, $endDate);
        $byPriority = $this->getTicketsByPriority($filteredQuery->clone(), $startDate, $endDate);
        $byStatus = $this->getTicketsByStatus($filteredQuery->clone(), $startDate, $endDate);
        $dailyTrend = $this->getDailyTrend($filteredQuery->clone(), $startDate, $endDate);
        $topRequesters = $this->getTopRequesters($filteredQuery->clone(), $startDate, $endDate);
        $vesselPerformance = $this->getVesselPerformance($startDate, $endDate, $companyId, $reportTab);
        $peakHours = $this->getPeakHours($filteredQuery->clone(), $startDate, $endDate);
        $slaBreaches = $this->getSlaBreaches($filteredQuery->clone(), $startDate, $endDate);
        $commonIssues = $this->getCommonIssues($filteredQuery->clone(), $startDate, $endDate);
        $byCompany = $this->getTicketsByCompany($startDate, $endDate, $locationType, $technicianId, $reportTab);
        $heatmapData = $this->getHeatmapData($filteredQuery->clone(), $startDate, $endDate);
        $vendorPerformance = $this->getVendorPerformance($startDate, $endDate, $companyId);

        // Filter options
        $companies = Company::where('is_active', true)->orderBy('name')->get();
        $technicians = User::whereIn('role', ['technician', 'admin'])->where('is_active', true)->orderBy('name')->get();
        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();

        return view('reports.index', compact(
            'stats', 'statsComparison', 'techPerformance', 'byCategory', 'byPriority', 
            'byStatus', 'dailyTrend', 'topRequesters', 'vesselPerformance',
            'peakHours', 'slaBreaches', 'commonIssues', 'byCompany', 'heatmapData',
            'vendorPerformance', 'period', 'companies', 'technicians', 'vendors',
            'companyId', 'locationType', 'technicianId', 'vendorId', 'customStart', 'customEnd',
            'startDate', 'endDate', 'reportTab', 'comparisonData'
        ));
    }

    private function calculateStats($query, $startDate, $endDate): array
    {
        $totalTickets = $query->clone()->whereBetween('created_at', [$startDate, $endDate])->count();
        $resolvedTickets = $query->clone()->whereBetween('resolved_at', [$startDate, $endDate])->count();
        $openTickets = $query->clone()->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotIn('status', ['resolved', 'closed'])->count();
        $overdueTickets = $query->clone()->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotIn('status', ['resolved', 'closed'])
            ->where('due_date', '<', now())->count();

        return [
            'total_tickets' => $totalTickets,
            'resolved_tickets' => $resolvedTickets,
            'open_tickets' => $openTickets,
            'overdue_tickets' => $overdueTickets,
            'avg_resolution_time' => round(TicketRating::whereBetween('created_at', [$startDate, $endDate])->avg('resolution_time_minutes') ?? 0),
            'avg_rating' => round(TicketRating::whereBetween('created_at', [$startDate, $endDate])->avg('rating') ?? 0, 1),
            'sla_compliance' => $this->calculateSlaCompliance($query->clone(), $startDate, $endDate),
            'first_response_avg' => $this->calculateAvgFirstResponse($query->clone(), $startDate, $endDate),
            'resolution_rate' => $totalTickets > 0 ? round(($resolvedTickets / $totalTickets) * 100, 1) : 0,
        ];
    }

    private function calculateComparison(array $current, array $prev): array
    {
        $comparison = [];
        foreach ($current as $key => $value) {
            $prevValue = $prev[$key] ?? 0;
            $change = $prevValue > 0 ? (($value - $prevValue) / $prevValue) * 100 : ($value > 0 ? 100 : 0);
            $comparison[$key] = [
                'value' => $value,
                'prev' => $prevValue,
                'change' => round($change, 1),
                'trend' => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'same'),
            ];
        }
        return $comparison;
    }

    private function calculateSlaCompliance($query, $startDate, $endDate): float
    {
        $total = $query->clone()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['resolved', 'closed'])
            ->count();

        if ($total === 0) return 100;

        $breached = $query->clone()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['resolved', 'closed'])
            ->where('sla_breached', true)
            ->count();

        return round((($total - $breached) / $total) * 100, 1);
    }

    private function calculateAvgFirstResponse($query, $startDate, $endDate): int
    {
        $tickets = $query->clone()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('first_response_at')
            ->get();

        if ($tickets->isEmpty()) return 0;

        $totalMinutes = $tickets->sum(fn($ticket) => $ticket->created_at->diffInMinutes($ticket->first_response_at));
        return round($totalMinutes / $tickets->count());
    }

    private function getTechnicianPerformance($startDate, $endDate, $companyId = null, $locationType = null, $reportTab = 'all')
    {
        return User::whereIn('role', ['technician', 'admin'])
            ->where('is_active', true)
            ->withCount(['ticketsAssigned as resolved_count' => function ($q) use ($startDate, $endDate, $companyId, $locationType, $reportTab) {
                $q->whereBetween('resolved_at', [$startDate, $endDate])
                    ->when($companyId, fn($q) => $q->where('company_id', $companyId))
                    ->when($locationType === 'vessel', fn($q) => $q->whereNotNull('vessel_name')->where('vessel_name', '!=', ''))
                    ->when($locationType === 'office', fn($q) => $q->where(function($q) {
                        $q->whereNull('vessel_name')->orWhere('vessel_name', '');
                    }))
                    ->when($reportTab === 'internal', fn($q) => $q->whereNull('vendor_id'))
                    ->when($reportTab === 'vendor', fn($q) => $q->whereNotNull('vendor_id'));
            }])
            ->withCount(['ticketsAssigned as total_assigned' => function ($q) use ($startDate, $endDate, $companyId, $locationType, $reportTab) {
                $q->whereBetween('created_at', [$startDate, $endDate])
                    ->when($companyId, fn($q) => $q->where('company_id', $companyId))
                    ->when($locationType === 'vessel', fn($q) => $q->whereNotNull('vessel_name')->where('vessel_name', '!=', ''))
                    ->when($locationType === 'office', fn($q) => $q->where(function($q) {
                        $q->whereNull('vessel_name')->orWhere('vessel_name', '');
                    }))
                    ->when($reportTab === 'internal', fn($q) => $q->whereNull('vendor_id'))
                    ->when($reportTab === 'vendor', fn($q) => $q->whereNotNull('vendor_id'));
            }])
            ->withAvg(['ratings as avg_rating' => fn($q) => $q->whereBetween('ticket_ratings.created_at', [$startDate, $endDate])], 'rating')
            ->withAvg(['ratings as avg_response' => fn($q) => $q->whereBetween('ticket_ratings.created_at', [$startDate, $endDate])], 'response_rating')
            ->withAvg(['ratings as avg_resolution' => fn($q) => $q->whereBetween('ticket_ratings.created_at', [$startDate, $endDate])], 'resolution_rating')
            ->withAvg(['ratings as avg_professionalism' => fn($q) => $q->whereBetween('ticket_ratings.created_at', [$startDate, $endDate])], 'professionalism_rating')
            ->withAvg(['ratings as avg_resolution_time' => fn($q) => $q->whereBetween('ticket_ratings.created_at', [$startDate, $endDate])], 'resolution_time_minutes')
            ->having('resolved_count', '>', 0)
            ->orderByDesc('avg_rating')
            ->get();
    }

    private function getTicketsByCategory($query, $startDate, $endDate)
    {
        return $query->clone()
            ->whereBetween('tickets.created_at', [$startDate, $endDate])
            ->join('categories', 'tickets.category_id', '=', 'categories.id')
            ->select('categories.name', 'categories.color', DB::raw('count(*) as count'))
            ->groupBy('categories.id', 'categories.name', 'categories.color')
            ->orderByDesc('count')
            ->get();
    }

    private function getTicketsByPriority($query, $startDate, $endDate)
    {
        return $query->clone()
            ->whereBetween('tickets.created_at', [$startDate, $endDate])
            ->join('priorities', 'tickets.priority_id', '=', 'priorities.id')
            ->select('priorities.name', 'priorities.color', DB::raw('count(*) as count'))
            ->groupBy('priorities.id', 'priorities.name', 'priorities.color')
            ->orderByDesc('count')
            ->get();
    }

    private function getTicketsByStatus($query, $startDate, $endDate)
    {
        $colors = ['open' => '#3B82F6', 'in_progress' => '#F59E0B', 'pending' => '#8B5CF6', 'resolved' => '#10B981', 'closed' => '#6B7280'];
        return $query->clone()
            ->whereBetween('tickets.created_at', [$startDate, $endDate])
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->map(function ($item) use ($colors) {
                $item->color = $colors[$item->status] ?? '#6B7280';
                $item->label = ucfirst(str_replace('_', ' ', $item->status));
                return $item;
            });
    }

    private function getDailyTrend($query, $startDate, $endDate)
    {
        return $query->clone()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    private function getTopRequesters($query, $startDate, $endDate, $limit = 10)
    {
        return $query->clone()
            ->whereBetween('tickets.created_at', [$startDate, $endDate])
            ->join('users', 'tickets.requester_id', '=', 'users.id')
            ->leftJoin('companies', 'users.company_id', '=', 'companies.id')
            ->select(
                'users.id', 'users.name', 'users.full_name', 'users.email', 'users.department',
                'companies.name as company_name',
                DB::raw('count(*) as ticket_count'),
                DB::raw('SUM(CASE WHEN tickets.status IN ("resolved", "closed") THEN 1 ELSE 0 END) as resolved_count')
            )
            ->groupBy('users.id', 'users.name', 'users.full_name', 'users.email', 'users.department', 'companies.name')
            ->orderByDesc('ticket_count')
            ->limit($limit)
            ->get();
    }

    private function getVesselPerformance($startDate, $endDate, $companyId = null, $reportTab = 'all')
    {
        return Ticket::whereBetween('tickets.created_at', [$startDate, $endDate])
            ->whereNotNull('tickets.vessel_name')
            ->where('tickets.vessel_name', '!=', '')
            ->when($companyId, fn($q) => $q->where('tickets.company_id', $companyId))
            ->when($reportTab === 'internal', fn($q) => $q->whereNull('tickets.vendor_id'))
            ->when($reportTab === 'vendor', fn($q) => $q->whereNotNull('tickets.vendor_id'))
            ->select(
                'vessel_name',
                DB::raw('count(*) as ticket_count'),
                DB::raw('SUM(CASE WHEN status IN ("resolved", "closed") THEN 1 ELSE 0 END) as resolved_count'),
                DB::raw('SUM(CASE WHEN sla_breached = 1 THEN 1 ELSE 0 END) as sla_breach_count'),
                DB::raw('AVG(CASE WHEN resolved_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, created_at, resolved_at) END) as avg_resolution_minutes')
            )
            ->groupBy('vessel_name')
            ->orderByDesc('ticket_count')
            ->get();
    }

    private function getPeakHours($query, $startDate, $endDate)
    {
        return $query->clone()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('HOUR(created_at) as hour'), DB::raw('count(*) as count'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->keyBy('hour');
    }

    private function getSlaBreaches($query, $startDate, $endDate, $limit = 10)
    {
        return $query->clone()
            ->whereBetween('tickets.created_at', [$startDate, $endDate])
            ->where('sla_breached', true)
            ->with(['requester', 'assignee', 'category', 'priority'])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    private function getCommonIssues($query, $startDate, $endDate, $limit = 10)
    {
        return $query->clone()
            ->whereBetween('tickets.created_at', [$startDate, $endDate])
            ->join('categories', 'tickets.category_id', '=', 'categories.id')
            ->leftJoin('sub_categories', 'tickets.sub_category_id', '=', 'sub_categories.id')
            ->select(
                'categories.name as category_name',
                'sub_categories.name as sub_category_name',
                DB::raw('count(*) as count')
            )
            ->groupBy('categories.id', 'categories.name', 'sub_categories.id', 'sub_categories.name')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();
    }

    private function getTicketsByCompany($startDate, $endDate, $locationType = null, $technicianId = null, $reportTab = 'all')
    {
        return Ticket::whereBetween('tickets.created_at', [$startDate, $endDate])
            ->when($locationType === 'vessel', fn($q) => $q->whereNotNull('tickets.vessel_name')->where('tickets.vessel_name', '!=', ''))
            ->when($locationType === 'office', fn($q) => $q->where(function($q) {
                $q->whereNull('tickets.vessel_name')->orWhere('tickets.vessel_name', '');
            }))
            ->when($technicianId, fn($q) => $q->where('tickets.assigned_to', $technicianId))
            ->when($reportTab === 'internal', fn($q) => $q->whereNull('tickets.vendor_id'))
            ->when($reportTab === 'vendor', fn($q) => $q->whereNotNull('tickets.vendor_id'))
            ->leftJoin('companies', 'tickets.company_id', '=', 'companies.id')
            ->select(
                DB::raw('COALESCE(companies.name, "Unassigned") as company_name'),
                DB::raw('count(*) as count'),
                DB::raw('SUM(CASE WHEN tickets.status IN ("resolved", "closed") THEN 1 ELSE 0 END) as resolved_count')
            )
            ->groupBy('companies.id', 'companies.name')
            ->orderByDesc('count')
            ->get();
    }

    private function getHeatmapData($query, $startDate, $endDate)
    {
        $data = $query->clone()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw('DAYOFWEEK(created_at) as day_of_week'),
                DB::raw('HOUR(created_at) as hour'),
                DB::raw('count(*) as count')
            )
            ->groupBy('day_of_week', 'hour')
            ->get();

        $heatmap = [];
        $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        
        foreach ($data as $item) {
            $dayIndex = $item->day_of_week - 1;
            $heatmap[] = [
                'day' => $days[$dayIndex],
                'day_index' => $dayIndex,
                'hour' => $item->hour,
                'count' => $item->count,
            ];
        }

        return collect($heatmap);
    }

    private function getVendorPerformance($startDate, $endDate, $companyId = null)
    {
        return Vendor::where('is_active', true)
            ->withCount(['tickets as total_tickets' => function ($q) use ($startDate, $endDate, $companyId) {
                $q->whereBetween('created_at', [$startDate, $endDate])
                    ->when($companyId, fn($q) => $q->where('company_id', $companyId));
            }])
            ->withCount(['tickets as resolved_tickets' => function ($q) use ($startDate, $endDate, $companyId) {
                $q->whereBetween('resolved_at', [$startDate, $endDate])
                    ->whereIn('status', ['resolved', 'closed'])
                    ->when($companyId, fn($q) => $q->where('company_id', $companyId));
            }])
            ->withCount(['tickets as open_tickets' => function ($q) use ($startDate, $endDate, $companyId) {
                $q->whereBetween('created_at', [$startDate, $endDate])
                    ->whereNotIn('status', ['resolved', 'closed'])
                    ->when($companyId, fn($q) => $q->where('company_id', $companyId));
            }])
            ->withCount(['tickets as sla_breached' => function ($q) use ($startDate, $endDate, $companyId) {
                $q->whereBetween('created_at', [$startDate, $endDate])
                    ->where('sla_breached', true)
                    ->when($companyId, fn($q) => $q->where('company_id', $companyId));
            }])
            ->with(['tickets' => function ($q) use ($startDate, $endDate, $companyId) {
                $q->whereBetween('created_at', [$startDate, $endDate])
                    ->whereNotNull('resolved_at')
                    ->when($companyId, fn($q) => $q->where('company_id', $companyId))
                    ->select('id', 'vendor_id', 'created_at', 'resolved_at');
            }])
            ->get()
            ->map(function ($vendor) {
                // Calculate avg resolution time
                $resolvedTickets = $vendor->tickets->filter(fn($t) => $t->resolved_at);
                $avgResolutionMinutes = $resolvedTickets->count() > 0
                    ? $resolvedTickets->avg(fn($t) => $t->created_at->diffInMinutes($t->resolved_at))
                    : 0;
                
                // Calculate SLA compliance
                $slaCompliance = $vendor->total_tickets > 0
                    ? round((($vendor->total_tickets - $vendor->sla_breached) / $vendor->total_tickets) * 100, 1)
                    : 100;

                $vendor->avg_resolution_minutes = round($avgResolutionMinutes);
                $vendor->sla_compliance = $slaCompliance;
                unset($vendor->tickets); // Remove tickets relation to reduce payload
                
                return $vendor;
            })
            ->filter(fn($v) => $v->total_tickets > 0)
            ->sortByDesc('total_tickets')
            ->values();
    }
}
