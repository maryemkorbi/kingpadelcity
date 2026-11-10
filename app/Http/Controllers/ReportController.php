<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The management reports. Each one is a single SQL statement: the work is done
 * by PostgreSQL and only the result crosses into PHP. Pulling every booking
 * into memory and looping would give the same numbers on this dataset and fall
 * over on a real one.
 */
class ReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $from = $request->date('from')
            ? Carbon::parse($request->string('from')->toString())->startOfDay()
            : Carbon::today()->subDays(27)->startOfDay();

        $to = $request->date('to')
            ? Carbon::parse($request->string('to')->toString())->endOfDay()
            : Carbon::today()->endOfDay();

        return view('reports.index', [
            'from'      => $from,
            'to'        => $to,
            'occupancy' => $this->occupancy($from, $to),
            'revenue'   => $this->revenueByWeek($from, $to),
            'clients'   => $this->clientActivity($from, $to),
        ]);
    }

    /**
     * Occupancy = booked hours / (open hours − blocked hours) × 100.
     *
     * Maintenance is removed from the denominator rather than counted as empty:
     * a court closed for resurfacing is not an unsold court, and counting it as
     * one would make a well-run club look idle.
     */
    private function occupancy(Carbon $from, Carbon $to): array
    {
        return DB::select(<<<'SQL'
            WITH days AS (
                SELECT d::date AS day
                FROM generate_series(?::date, ?::date, '1 day') AS d
            ),
            open_hours AS (
                SELECT c.id   AS court_id,
                       c.name AS court_name,
                       SUM(EXTRACT(EPOCH FROM (o.closes_at - o.opens_at)) / 3600) AS hours
                FROM days
                JOIN courts c ON c.is_active
                JOIN opening_hours o ON o.day_of_week = EXTRACT(DOW FROM days.day)
                WHERE NOT o.is_closed
                GROUP BY c.id, c.name
            ),
            blocked AS (
                SELECT court_id,
                       SUM(EXTRACT(EPOCH FROM (ends_at - starts_at)) / 3600) AS hours
                FROM court_blocks
                WHERE starts_at >= ? AND starts_at <= ?
                GROUP BY court_id
            ),
            booked AS (
                SELECT court_id,
                       SUM(EXTRACT(EPOCH FROM (ends_at - starts_at)) / 3600) AS hours
                FROM bookings
                WHERE state IN ('confirmed','completed','no_show')
                  AND starts_at >= ? AND starts_at <= ?
                GROUP BY court_id
            )
            SELECT o.court_name,
                   ROUND(COALESCE(bk.hours, 0)::numeric, 1)                          AS booked_hours,
                   ROUND((o.hours - COALESCE(bl.hours, 0))::numeric, 1)              AS available_hours,
                   ROUND(
                       CASE WHEN (o.hours - COALESCE(bl.hours, 0)) > 0
                            THEN COALESCE(bk.hours, 0) / (o.hours - COALESCE(bl.hours, 0)) * 100
                            ELSE 0 END::numeric, 1)                                  AS occupancy_pct
            FROM open_hours o
            LEFT JOIN blocked bl ON bl.court_id = o.court_id
            LEFT JOIN booked  bk ON bk.court_id = o.court_id
            ORDER BY o.court_name
        SQL, [$from, $to, $from, $to, $from, $to]);
    }

    /**
     * Revenue per week. generate_series produces the weeks, so a week with no
     * takings appears as zero instead of vanishing from the chart — a chart
     * with missing weeks is a chart that misleads.
     */
    private function revenueByWeek(Carbon $from, Carbon $to): array
    {
        return DB::select(<<<'SQL'
            SELECT to_char(w.week, 'DD/MM')                       AS label,
                   COALESCE(SUM(p.amount), 0)                     AS revenue,
                   COALESCE(SUM(CASE WHEN b.coach_id IS NOT NULL THEN p.amount END), 0) AS coaching
            FROM generate_series(date_trunc('week', ?::timestamptz),
                                 date_trunc('week', ?::timestamptz),
                                 '1 week') AS w(week)
            LEFT JOIN payments p ON date_trunc('week', p.paid_at) = w.week
            LEFT JOIN bookings b ON b.id = p.booking_id
            GROUP BY w.week
            ORDER BY w.week
        SQL, [$from, $to]);
    }

    private function clientActivity(Carbon $from, Carbon $to): array
    {
        return DB::select(<<<'SQL'
            SELECT c.forename || ' ' || c.surname AS client,
                   c.is_member,
                   COUNT(b.id)                    AS bookings,
                   COALESCE(SUM(b.rate_applied), 0) AS value
            FROM clients c
            JOIN bookings b ON b.client_id = c.id
            WHERE b.starts_at >= ? AND b.starts_at <= ?
              AND b.state IN ('confirmed','completed','no_show')
            GROUP BY c.id, c.forename, c.surname, c.is_member
            ORDER BY COUNT(b.id) DESC
            LIMIT 15
        SQL, [$from, $to]);
    }
}
