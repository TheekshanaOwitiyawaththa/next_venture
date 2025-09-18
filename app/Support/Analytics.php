<?php

namespace App\Support;

use Illuminate\Support\Facades\Redis;
use DateTimeInterface;

class Analytics
{
    /** Increment KPIs & leaderboard when an order completes */
    public static function incForOrder(int $customerId, float $amount, ?DateTimeInterface $at = null): void
    {
        $at   = $at ?? now();
        $date = $at->format('Y-m-d');

        // pipeline = fast; use transaction() if you want atomicity
        Redis::pipeline(function ($pipe) use ($date, $customerId, $amount) {
            $pipe->incrbyfloat("kpi:revenue:{$date}", $amount);
            $pipe->incr("kpi:orders:{$date}");
            $pipe->zincrby('leaderboard:customers', $amount, (string) $customerId);
        });
    }

    /** Decrement KPIs & leaderboard when a refund is processed */
    public static function decForRefund(int $customerId, float $amount, ?DateTimeInterface $at = null): void
    {
        $at   = $at ?? now();
        $date = $at->format('Y-m-d');

        Redis::pipeline(function ($pipe) use ($date, $customerId, $amount) {
            $pipe->incrbyfloat("kpi:revenue:{$date}", -$amount);
            // do not change order count on refund
            $pipe->zincrby('leaderboard:customers', -$amount, (string) $customerId);
        });
    }

    /** Read today’s KPIs (revenue, order count, average value) */
    public static function getDailyKpis(?DateTimeInterface $at = null): array
    {
        $at      = $at ?? now();
        $date    = $at->format('Y-m-d');
        $revenue = (float) (Redis::get("kpi:revenue:{$date}") ?? 0);
        $orders  = (int)   (Redis::get("kpi:orders:{$date}")  ?? 0);
        $aov     = $orders > 0 ? round($revenue / $orders, 2) : 0.0;

        return compact('date', 'revenue', 'orders', 'aov');
    }

    /** Top N customers leaderboard: [customer_id => total_spend] */
    public static function leaderboardTop(int $limit = 10): array
    {
        $rows = Redis::zrevrange('leaderboard:customers', 0, $limit - 1, true);
        $out  = [];
        foreach ($rows as $member => $score) {
            $out[(int) $member] = (float) $score;
        }
        return $out;
    }

    /** (Optional) Clear a day’s counters */
    public static function resetDay(?DateTimeInterface $at = null): void
    {
        $at   = $at ?? now();
        $date = $at->format('Y-m-d');
        Redis::del("kpi:revenue:{$date}", "kpi:orders:{$date}");
    }
}
