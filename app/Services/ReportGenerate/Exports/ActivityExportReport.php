<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;
use App\Traits\UserHierarchy;

class ActivityExportReport
{
    private $progressCallback;

    private const TYPES = [
        'meeting' => 'Meetings',
        'expert_camp' => 'Ask The Expert Camp',
        'milestone' => 'Milestone Celebration',
        'green_certificate' => 'GO Green Certificate',
        'rim_test' => 'Rim Test',
        'weight_test' => 'Weight Test',
    ];

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }

    protected function applyFilters($query, array $filters)
    {
        return $query
            ->when(
                !empty($filters['activity_type']),
                fn($q) => $q->where('a.activity_type', $filters['activity_type'])
            )
            ->when(
                !empty($filters['search']),
                function ($q) use ($filters) {
                    $search = $filters['search'];
                    $q->where(function ($sub) use ($search) {
                        $sub->where('a.customer_name', 'like', "%$search%")
                            ->orWhere('a.phone_number', 'like', "%$search%")
                            ->orWhere('a.meeting_title', 'like', "%$search%");
                    });
                }
            )
            ->when(
                !empty($filters['created_by']),
                fn($q) => $q->where('a.created_by', $filters['created_by'])
            )
            ->when(
                !empty($filters['state']),
                fn($q) => $q->where('a.state', $filters['state'])
            )
            ->when(
                !empty($filters['city']),
                fn($q) => $q->where('a.city', $filters['city'])
            )
            ->when(
                !empty($filters['meeting_date']),
                fn($q) => $q->whereDate('a.meeting_date', $filters['meeting_date'])
            )
            ->when(
                !empty($filters['payment_status']),
                fn($q) => $q->where('a.payment_status', $filters['payment_status'])
            )
            ->when(
                !empty($filters['from_date']),
                fn($q) => $q->whereDate('a.created_at', '>=', $filters['from_date'])
            )
            ->when(
                !empty($filters['to_date']),
                fn($q) => $q->whereDate('a.created_at', '<=', $filters['to_date'])
            )
            ->when(
                !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to']),
                function ($q) use ($filters) {
                    $from = $filters['dateRange']['from'];
                    $to = $filters['dateRange']['to'];

                    $q->where(function ($sub) use ($from, $to) {
                        $sub->whereBetween(DB::raw('DATE(a.meeting_date)'), [$from, $to])
                            ->orWhereBetween(DB::raw('DATE(a.created_at)'), [$from, $to]);
                    });
                }
            );
    }

    protected function baseQuery(array $filters)
    {
        $query = DB::table('activities as a')
            ->leftJoin('users as u', 'a.created_by', '=', 'u.id')
            ->leftJoin('companies as bp', 'a.bill_paid_by_id', '=', 'bp.id');

        $query = UserHierarchy::applyUserScope($query, 'u');

        return $this->applyFilters($query, $filters);
    }

    protected function reportQuery(array $filters)
    {
        return $this->baseQuery($filters)
            ->select(
                'a.id',
                'a.activity_type',
                'a.customer_name',
                'a.phone_number',
                'a.meeting_title',
                'a.meeting_type',
                'a.meeting_date',
                'a.cost',
                'a.billing_amount',
                'a.bill_paid_by',
                'a.payment_status',
                'a.customer_role',
                'a.district',
                'a.image',
                'bp.owner_name as bill_paid_by_name',
                'a.created_at',
                'u.user_name as created_by',
                DB::raw("(SELECT COUNT(*) FROM activity_attendees at WHERE at.activity_id = a.id) as attendees"),
                DB::raw("(SELECT GROUP_CONCAT(CONCAT(at.name, IF(at.phone IS NOT NULL AND at.phone != '', CONCAT(' (', at.phone, ')'), '')) SEPARATOR ' | ') FROM activity_attendees at WHERE at.activity_id = a.id) as attendee_details"),
                DB::raw("(SELECT GROUP_CONCAT(c.owner_name SEPARATOR ', ') FROM activity_dealers ad LEFT JOIN companies c ON ad.dealer_id = c.id WHERE ad.activity_id = a.id) as dealers")
            );
    }

    public function getCount(array $filters): int
    {
        return (int) $this->baseQuery($filters)
            ->select(DB::raw('COUNT(DISTINCT a.id) as total'))
            ->value('total');
    }

    public function export($handle, array $filters): void
    {
        $exportTypes = !empty($filters['activity_type'])
            ? [$filters['activity_type']]
            : array_keys(self::TYPES);

        $writeSectionTitle = count($exportTypes) > 1;

        foreach ($exportTypes as $type) {
            if (!isset(self::TYPES[$type])) {
                continue;
            }

            $headerWritten = false;
            $typeFilters = array_merge($filters, ['activity_type' => $type]);

            $this->reportQuery($typeFilters)
                ->orderByDesc('a.id')
                ->chunk(300, function ($rows) use ($handle, $type, $writeSectionTitle, &$headerWritten) {
                    if (!$headerWritten) {
                        if ($writeSectionTitle) {
                            fputcsv($handle, [self::TYPES[$type]]);
                        }
                        fputcsv($handle, $this->headersFor($type));
                        $headerWritten = true;
                    }

                    foreach ($rows as $row) {
                        fputcsv($handle, $this->rowFor($type, $row));
                    }

                    if ($this->progressCallback) {
                        call_user_func($this->progressCallback, count($rows));
                    }
                });

            if ($headerWritten && $writeSectionTitle) {
                fputcsv($handle, []);
            }
        }
    }

    private function headersFor(string $type): array
    {
        return match ($type) {
            'meeting' => [
                'ID',
                'Activity',
                'Meeting Title',
                'Meeting Type',
                'Meeting Date',
                'Billing Amount',
                'Bill Paid By',
                'Payment Status',
                'Dealer',
                'Attendees',
                'Attendee Names',
                'Created By',
                'Created At',
            ],
            'expert_camp' => [
                'ID',
                'Activity',
                'Attendees',
                'Attendee Names',
                'Created By',
                'Created At',
            ],
            'milestone' => [
                'ID',
                'Activity',
                'Customer Name',
                'Phone',
                'Cost',
                'Customer Role',
                'District',
                'Created By',
                'Created At',
            ],
            'green_certificate' => [
                'ID',
                'Activity',
                'Customer Name',
                'Phone',
                'Customer Role',
                'District',
                'Created By',
                'Created At',
            ],
            'rim_test' => [
                'ID',
                'Activity',
                'Customer Name',
                'Phone',
                'Customer Role',
                'District',
                'Photo',
                'Created By',
                'Created At',
            ],
            'weight_test' => [
                'ID',
                'Activity',
                'Customer Name',
                'Phone',
                'Customer Role',
                'District',
                'Photo',
                'Created By',
                'Created At',
            ],
            default => ['ID', 'Activity', 'Created By', 'Created At'],
        };
    }

    private function rowFor(string $type, object $row): array
    {
        $label = self::TYPES[$row->activity_type] ?? $row->activity_type;

        return match ($type) {
            'meeting' => [
                $row->id,
                $label,
                $row->meeting_title,
                $row->meeting_type,
                $row->meeting_date,
                $row->billing_amount,
                $this->billPaidByLabel($row),
                $this->paymentStatusLabel($row),
                $row->dealers,
                $row->attendees,
                $row->attendee_details,
                $row->created_by,
                $row->created_at,
            ],
            'expert_camp' => [
                $row->id,
                $label,
                $row->attendees,
                $row->attendee_details,
                $row->created_by,
                $row->created_at,
            ],
            'milestone' => [
                $row->id,
                $label,
                $row->customer_name,
                $row->phone_number,
                $row->cost,
                $row->customer_role,
                $row->district,
                $row->created_by,
                $row->created_at,
            ],
            'green_certificate' => [
                $row->id,
                $label,
                $row->customer_name,
                $row->phone_number,
                $row->customer_role,
                $row->district,
                $row->created_by,
                $row->created_at,
            ],
            'rim_test', 'weight_test' => [
                $row->id,
                $label,
                $row->customer_name,
                $row->phone_number,
                $row->customer_role,
                $row->district,
                $row->image,
                $row->created_by,
                $row->created_at,
            ],
            default => [
                $row->id,
                $label,
                $row->created_by,
                $row->created_at,
            ],
        };
    }

    private function billPaidByLabel(object $row): string
    {
        if ($row->bill_paid_by === 'dealer') {
            return $row->bill_paid_by_name ?: 'Dealer';
        }

        if ($row->bill_paid_by === 'self') {
            return 'Self';
        }

        return $row->bill_paid_by ?? '';
    }

    private function paymentStatusLabel(object $row): string
    {
        return match ($row->payment_status) {
            'paid' => 'Paid',
            'pending' => 'Pending',
            'not_done' => 'Not Done',
            default => $row->payment_status ?? '',
        };
    }
}
