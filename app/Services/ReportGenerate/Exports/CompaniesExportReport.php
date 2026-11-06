<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;

class CompaniesExportReport
{
    private $progressCallback;

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }


    protected function applyFilters($query, $filters)
    {
        return $query->when(
            !empty($filters['id']),
            fn($q) =>
            $q->where('companies.cmp_id', $filters['id'])
        )
            ->when(
                !empty($filters['cmp_id']),
                fn($q) =>
                $q->where('companies.cmp_id', $filters['cmp_id'])
            )

            ->when(
                !empty($filters['company_type']),
                fn($q) =>
                $q->where('companies.company_type', $filters['company_type'])
            )

            ->when(
                !empty($filters['companyName']),
                fn($q) =>
                $q->where('companies.company_name', 'like', '%' . trim($filters['companyName']) . '%')
            )

            ->when(
                !empty($filters['customerName']),
                fn($q) =>
                $q->where('companies.owner_name', 'like', '%' . trim($filters['customerName']) . '%')
            )

            ->when(
                !empty($filters['phoneNumber']),
                fn($q) =>
                $q->where('companies.phone', 'like', '%' . trim($filters['phoneNumber']) . '%')
            )

            ->when(
                !empty($filters['email']),
                fn($q) =>
                $q->where('companies.email', 'like', '%' . trim($filters['email']) . '%')
            )

            ->when(
                !empty($filters['state']),
                fn($q) =>
                $q->where('companies.state', 'like', '%' . trim($filters['state']) . '%')
            )
           
            ->when(
                !empty($filters['zone']),
                fn($q) =>
                $q->where('companies.zone', 'like', '%' . trim($filters['zone']) . '%')
            )

            ->when(
                !empty($filters['status']),
                fn($q) =>
                $q->where('companies.status', $filters['status'])
            )

            ->when(
                (isset($filters['is_prospective']) && $filters['is_prospective'] !== '' && $filters['is_prospective'] !== null)
                || (isset($filters['isProspective']) && $filters['isProspective'] !== '' && $filters['isProspective'] !== null),
                function ($q) use ($filters) {
                    $raw = $filters['is_prospective'] ?? $filters['isProspective'];
                    $isProspective = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    if ($isProspective === null) {
                        if ($raw === '1' || $raw === 1 || strtolower(trim((string)$raw)) === 'yes') {
                            $isProspective = true;
                        } elseif ($raw === '0' || $raw === 0 || strtolower(trim((string)$raw)) === 'no') {
                            $isProspective = false;
                        }
                    }

                    if ($isProspective) {
                        $q->where('companies.is_prospective', 1);
                    } else {
                        $q->where(function ($sub) {
                            $sub->where('companies.is_prospective', 0)
                                ->orWhereNull('companies.is_prospective');
                        });
                    }
                }
            )

            ->when(
                !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to']),
                fn($q) =>
                $q->whereBetween('companies.created_at', [
                    $filters['dateRange']['from'] . ' 00:00:00',
                    $filters['dateRange']['to'] . ' 23:59:59'
                ])
            );
    }


    protected function query($filters)
    {

        $query = DB::table('companies');

        $query = $this->applyFilters($query, $filters);
        return $query;
    }

    /*
    |--------------------------------------------------------------------------
    | COUNT FOR PROGRESS
    |--------------------------------------------------------------------------
    */
    public function getCount(array $filters): int
    {

        $query = $this->query($filters);

        return $query->count();
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT COMPANIES REPORT
    |--------------------------------------------------------------------------
    */
    public function export($handle, array $filters): void
    {
        fputcsv($handle, [
            'Sr No',
            'ID',
            'MRH ID',
            'Name',
            'Type',
            'Email',
            'Phone',
            'Alternate Phone',
            'Address',
            'DOB',
            'GST Number',
            'City',
            'State',
            'Pincode',
            'Zone',
            'Is Prospective',
            'Status',
            'Created At',
            'Updated At'
        ]);

        $sr = 1;

        $query = $this->query($filters);
        $query->select('companies.*')

            ->orderByDesc('companies.id')

            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {

                    fputcsv($handle, [
                        $sr++,
                        $row->id,
                        $row->cmp_id,
                        $row->owner_name,
                        $row->company_type,
                        $row->email,
                        $row->phone,
                        $row->alternate_phone,
                        $row->address,
                        $row->dob,
                        $row->gst_number,
                        $row->city,
                        $row->state,
                        $row->pincode,
                        $row->zone,
                        (!empty($row->is_prospective) && ($row->is_prospective == 1 || $row->is_prospective === true || $row->is_prospective === '1')) ? 'Yes' : 'No',
                        $row->status,
                        $row->created_at,
                        $row->updated_at
                    ]);
                }

                if ($this->progressCallback) {
                    call_user_func($this->progressCallback, count($rows));
                }
            });
    }
}
