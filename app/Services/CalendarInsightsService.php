<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class CalendarInsightsService
{
    /**
     * Summarize calendar activities for the active period.
     *
     * @param  Collection<int, array<string, mixed>>  $activities
     * @return array<string, mixed>
     */
    public function summarizePeriod(Collection $activities, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $totalCount = $activities->count();
        $completedCount = $activities->where('is_completed', true)->count();

        $byDate = $activities->groupBy('date');
        $busiestDay = null;
        $maxCount = 0;

        foreach ($byDate as $date => $group) {
            $count = $group->count();
            if ($count > $maxCount) {
                $maxCount = $count;
                $busiestDay = [
                    'date' => $date,
                    'label' => CarbonImmutable::parse((string) $date)->translatedFormat('D, d M'),
                    'count' => $count,
                ];
            }
        }

        $upcomingDeadlines = $activities
            ->filter(fn (array $item): bool => (bool) $item['is_deadline'] && ! (bool) $item['is_completed'])
            ->sortBy('date')
            ->take(5)
            ->values()
            ->all();

        $distribution = [
            'task' => $activities->where('source', 'task')->count(),
            'project_deadline' => $activities->where('source', 'project_deadline')->count(),
            'milestone' => $activities->where('source', 'milestone')->count(),
            'habit' => $activities->where('source', 'habit')->count(),
            'event' => $activities->where('source', 'event')->count(),
        ];

        return [
            'total_count' => $totalCount,
            'completed_count' => $completedCount,
            'busiest_day' => $busiestDay,
            'upcoming_deadlines' => $upcomingDeadlines,
            'distribution' => $distribution,
        ];
    }
}
