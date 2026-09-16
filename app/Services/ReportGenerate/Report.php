<?php

namespace App\Services\ReportGenerate;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\ReportGenerate\Exports\LeadExportReport;
use App\Services\ReportGenerate\Exports\AttendanceExportReport;
use App\Services\ReportGenerate\Exports\UserExportReport;
use App\Services\ReportGenerate\Exports\LeaveExportReport;
use App\Services\ReportGenerate\Exports\CompaniesExportReport;
use App\Services\ReportGenerate\Exports\VisitExportReport;
use App\Services\ReportGenerate\Exports\ExpenseExportReport;
use App\Services\ReportGenerate\Exports\ActivityExportReport;
use App\Services\ReportGenerate\Exports\OrderExportReport;

class Report
{
    private $sessionId;
    private $progressCallback;

    /**
     * Generate report with POST support and progress tracking
     */
    public function generateWithProgress(string $reportBy, array $filters = [])
    {
        $this->sessionId = Str::uuid()->toString();

        Cache::put("report_progress_{$this->sessionId}", [
            'status' => 'started',
            'total' => 0,
            'processed' => 0,
            'percentage' => 0
        ], now()->addMinutes(30));

        $total = $this->getTotalCount($reportBy, $filters);

        $this->updateProgress([
            'status' => 'started',
            'total' => $total,
            'processed' => 0,
            'percentage' => 0
        ]);
        $processed = 0;
        $tempFile = tempnam(sys_get_temp_dir(), 'report_');
        $handle = fopen($tempFile, 'w');
        $this->progressCallback = function ($count) use ($total, &$processed) {
            $processed += $count;
            $percentage = $total > 0 ? round(($processed / $total) * 100, 2) : 0;

            $this->updateProgress([
                'status' => 'processing',
                'total' => $total,
                'processed' => $processed,
                'percentage' => $percentage
            ]);
        };

        try {
            // Generate report
            match ($reportBy) {
                'leads_data' => (new LeadExportReport($this->progressCallback))->export($handle, $filters),
                'expenses' => (new expenseExportReport($this->progressCallback))->export($handle, $filters),
                'user_record' => (new UserExportReport($this->progressCallback))->export($handle, $filters),
                'attendance_sheet' => (new AttendanceExportReport($this->progressCallback))->export($handle, $filters),
                'leave_report' => (new LeaveExportReport($this->progressCallback))->export($handle, $filters),
                'companies_reports' => (new CompaniesExportReport($this->progressCallback))->export($handle, $filters),
                'visit_report' => (new VisitExportReport($this->progressCallback))->export($handle, $filters),
                'activity_report' => (new ActivityExportReport($this->progressCallback))->export($handle, $filters),
                'order_report' => (new OrderExportReport($this->progressCallback))->export($handle, $filters),
                default => throw new \Exception('Unsupported report'),
            };

            fclose($handle);

            // Read file and encode
            $fileContent = base64_encode(file_get_contents($tempFile));
            unlink($tempFile);

            // Update final progress
            $this->updateProgress([
                'status' => 'completed',
                'total' => $total,
                'processed' => $processed,
                'percentage' => 100,
                'file' => $fileContent,
                'filename' => $reportBy . '_report.csv'
            ]);
        } catch (\Exception $e) {
            $this->updateProgress([
                'status' => 'failed',
                'message' => $e->getMessage()
            ]);
        }

        return [
            'session_id' => $this->sessionId,
            'status' => 'processing'
        ];
    }

    /**
     * Get progress for a session
     */
    public function getProgress(string $sessionId)
    {
        $progress = Cache::get("report_progress_{$sessionId}");

        if (!$progress) {
            return [
                'status' => 'not_found',
                'message' => 'Session not found or expired'
            ];
        }

        return $progress;
    }

    /**
     * Update progress in cache
     */
    private function updateProgress(array $data)
    {
        if ($this->sessionId) {
            Cache::put(
                "report_progress_{$this->sessionId}",
                $data,
                now()->addMinutes(30)
            );
        }
    }

    /**
     * Standard CSV download (existing functionality)
     */
    public function generate(string $reportBy, array $filters = [])
    {
        return new StreamedResponse(function () use ($reportBy, $filters) {

            $handle = fopen('php://output', 'w');

            match ($reportBy) {
                'leads_data' => (new LeadExportReport($this->progressCallback))->export($handle, $filters),
                'expenses' => (new ExpenseExportReport($this->progressCallback))->export($handle, $filters),
                'user_record' => (new UserExportReport($this->progressCallback))->export($handle, $filters),
                'attendance_sheet' => (new AttendanceExportReport($this->progressCallback))->export($handle, $filters),
                'leave_report' => (new LeaveExportReport($this->progressCallback))->export($handle, $filters),
                'companies_reports' => (new CompaniesExportReport($this->progressCallback))->export($handle, $filters),
                'visit_report' => (new VisitExportReport($this->progressCallback))->export($handle, $filters),
                'activity_report' => (new ActivityExportReport($this->progressCallback))->export($handle, $filters),
                'order_report' => (new OrderExportReport($this->progressCallback))->export($handle, $filters),
                default => abort(400, 'Unsupported report'),
            };

            fclose($handle);
        }, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $reportBy . '_report.csv"',
            'Cache-Control'       => 'no-store, no-cache',
        ]);
    }

    /**
     * Get total count for progress calculation
     */
    private function getTotalCount(string $reportBy, array $filters): int
    {
        return match ($reportBy) {
            'leads_data' => (new LeadExportReport())->getCount($filters),
            'expenses' => (new expenseExportReport())->getCount($filters),
            'user_record' => (new UserExportReport())->getCount($filters),
            'attendance_sheet' => (new AttendanceExportReport())->getCount($filters),
            'leave_report' => (new LeaveExportReport())->getCount($filters),
            'companies_reports' => (new CompaniesExportReport())->getCount($filters),
            'visit_report' => (new VisitExportReport())->getCount($filters),
            'activity_report' => (new ActivityExportReport())->getCount($filters),
            'order_report' => (new OrderExportReport())->getCount($filters),
            default => 0,
        };
    }
}
