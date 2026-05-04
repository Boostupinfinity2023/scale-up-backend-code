<?php

namespace App\Services\ReportGenerate;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\ReportGenerate\Exports\LeadExportReport;
use App\Services\ReportGenerate\Exports\AttendanceExportReport;

class Report
{
    private $sessionId;
    private $progressCallback;

    /**
     * Generate report with POST support and progress tracking
     */
    public function generateWithProgress(string $reportBy, array $filters = [])
    {
        // Generate unique session ID
        $this->sessionId = Str::uuid()->toString();

        // Initialize progress in cache
        Cache::put("report_progress_{$this->sessionId}", [
            'status' => 'started',
            'total' => 0,
            'processed' => 0,
            'percentage' => 0
        ], now()->addMinutes(30));

        // Get total count
        $total = $this->getTotalCount($reportBy, $filters);

        $this->updateProgress([
            'status' => 'started',
            'total' => $total,
            'processed' => 0,
            'percentage' => 0
        ]);

        // Process report in background (for immediate response)
        $processed = 0;

        // Store data temporarily
        $tempFile = tempnam(sys_get_temp_dir(), 'report_');
        $handle = fopen($tempFile, 'w');

        // Set progress callback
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
                'expenses' => $this->exportExpensess($handle, $filters),
                'user_record' => $this->exportUser($handle, $filters),
                'attendance_sheet' => (new AttendanceExportReport($this->progressCallback))->export($handle, $filters),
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
                'expenses' => $this->exportExpensess($handle, $filters),
                'user_record' => $this->exportUser($handle, $filters),
                'attendance_sheet' => (new AttendanceExportReport($this->progressCallback))->export($handle, $filters),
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
            'expenses' => DB::table('cmp_expense')->count(),
            'user_record' => DB::table('users')->count(),
            'attendance_sheet' => (new AttendanceExportReport())->getCount($filters),
            default => 0,
        };
    }

    /**
     * Expense Report
     */
    private function exportExpensess($handle, array $filters)
    {
        fputcsv($handle, [
            'Expense ID',
            'Title',
            'Date',
            'Time',
            'Price',
            'Description',
            'Status',
            'Created at',
        ]);

        DB::table('cmp_expense')
            ->orderBy('id')
            ->chunk(500, function ($rows) use ($handle) {
                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $row->id,
                        $row->title,
                        $row->date,
                        $row->time,
                        $row->price,
                        $row->description,
                        $row->status,
                        $row->created_at,
                    ]);
                }

                if ($this->progressCallback) {
                    call_user_func($this->progressCallback, count($rows));
                }
            });
    }

    /**
     * User Report
     */
    private function exportUser($handle, array $filters)
    {
        fputcsv($handle, [
            'User ID',
            'User Name',
            'Contact Number',
            'Email',
            'Device Name',
            'Device ID',
            'Status',
            'Created at',
        ]);

        DB::table('users')
            ->orderBy('id')
            ->chunk(5, function ($rows) use ($handle) {
                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $row->id,
                        $row->user_name,
                        $row->contact_number,
                        $row->email,
                        $row->device_name,
                        $row->device_id,
                        $row->status,
                        $row->created_at,
                    ]);
                }

                if ($this->progressCallback) {
                    call_user_func($this->progressCallback, count($rows));
                }
            });
    }
}
