<?php

declare(strict_types=1);

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    /**
     * Build CSV content string for the given report data.
     *
     * @param  array<string, mixed>  $report
     */
    public function buildCsvContent(array $report): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, ['OurTask Reports & Analytics']);
        fputcsv($handle, ['Period', $report['period_label'], $report['start_date'].' to '.$report['end_date']]);
        fputcsv($handle, []);

        fputcsv($handle, ['Metric', 'Value']);
        fputcsv($handle, ['Tasks Completed', $report['completedTasks'].' / '.$report['totalTasks']]);
        fputcsv($handle, ['Task Completion Rate (%)', $report['taskCompletionRate'].'%']);
        fputcsv($handle, ['Overdue Tasks', $report['overdueTasksCount']]);
        fputcsv($handle, ['Active Projects', $report['activeProjectsCount']]);
        fputcsv($handle, ['Average Project Progress (%)', $report['avgProjectProgress'].'%']);
        fputcsv($handle, ['Habit Consistency (%)', $report['habitConsistency'].'%']);
        fputcsv($handle, ['Calendar Events', $report['eventsCount']]);
        fputcsv($handle, ['Productivity Score', $report['productivityScore'].' / 100']);
        fputcsv($handle, []);

        fputcsv($handle, ['Active Projects', 'Completed Tasks', 'Total Tasks', 'Progress (%)']);
        foreach ($report['activeProjects'] as $project) {
            fputcsv($handle, [
                $project['name'],
                $project['completed'],
                $project['total'],
                $project['percent'].'%',
            ]);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['Active Habits', 'Completed Days', 'Scheduled Days', 'Consistency (%)', 'Current Streak', 'Best Streak']);
        foreach ($report['habitRows'] as $habit) {
            fputcsv($handle, [
                $habit['name'],
                $habit['completed'],
                $habit['scheduled'],
                $habit['pct'].'%',
                $habit['current_streak'],
                $habit['best_streak'],
            ]);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Stream a CSV download response.
     *
     * @param  array<string, mixed>  $report
     */
    public function streamCsv(array $report): StreamedResponse
    {
        $filename = 'ourtask-report-'.$report['start_date'].'-to-'.$report['end_date'].'.csv';
        $csv = $this->buildCsvContent($report);

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
