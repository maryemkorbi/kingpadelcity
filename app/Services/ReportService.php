<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The management reports (use case "Consult the reports"). Each figure is a
 * single SQL statement: the work is done by PostgreSQL and only the result
 * crosses into PHP. Pulling every booking into memory and looping would give
 * the same numbers on this dataset and fall over on a real one.
 *
 * The reports page and its PDF export both read their figures from here, so
 * the printed report can never disagree with the screen.
 */
class ReportService
{
    /** The period shown when none is chosen: the last four weeks. */
    public const DEFAULT_DAYS = 28;

    /**
     * Turns the dates typed on the form into a period. An empty field falls
     * back to the default; dates typed in the wrong order are swapped rather
     * than producing an empty report.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function period(?string $from, ?string $to): array
    {
        $start = $from ? Carbon::parse($from) : Carbon::today()->subDays(self::DEFAULT_DAYS - 1);
        $end   = $to ? Carbon::parse($to) : Carbon::today();

        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        return [$start->copy()->startOfDay(), $end->copy()->endOfDay()];
    }

    /** Everything the page and the PDF show, for one period. */
    public function figures(Carbon $from, Carbon $to): array
    {
        $occupancy = $this->occupancy($from, $to);
        $revenue   = $this->revenueByWeek($from, $to);

        $booked    = array_sum(array_map(fn ($r) => (float) $r->booked_hours, $occupancy));
        $available = array_sum(array_map(fn ($r) => (float) $r->available_hours, $occupancy));

        return [
            'occupancy' => $occupancy,
            'revenue'   => $revenue,
            'clients'   => $this->clientActivity($from, $to),
            'totals'    => [
                'booked_hours'    => round($booked, 1),
                'available_hours' => round($available, 1),
                'occupancy_pct'   => $available > 0 ? round($booked / $available * 100, 1) : 0.0,
                'revenue'         => array_sum(array_map(fn ($r) => (float) $r->revenue, $revenue)),
                'coaching'        => array_sum(array_map(fn ($r) => (float) $r->coaching, $revenue)),
            ],
        ];
    }

    /**
     * Occupancy = booked hours / (open hours − blocked hours) × 100.
     *
     * Maintenance is removed from the denominator rather than counted as empty:
     * a court closed for resurfacing is not an unsold court, and counting it as
     * one would make a well-run club look idle.
     */
    public function occupancy(Carbon $from, Carbon $to): array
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
    public function revenueByWeek(Carbon $from, Carbon $to): array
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

    /** The fifteen most active clients over the period. */
    public function clientActivity(Carbon $from, Carbon $to): array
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
