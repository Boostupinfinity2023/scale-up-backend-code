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

    /*
    |--------------------------------------------------------------------------
    | COUNT FOR PROGRESS
    |--------------------------------------------------------------------------
    */
    public function getCount(array $filters): int
    {
        return DB::table('companies')

            ->when(
                !empty($filters['id']),
                fn($q) =>
                $q->where('companies.id', $filters['id'])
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

            ->count();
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
            'Company ID',
            'Company Name',
            'Owner Name',
            'Company Type',
            'Email',
            'Phone',
            'Alternate Phone',
            'Address',
            'DOB',
            'GST Number',
            'City',
            'State',
            'Pincode',
            'IP Address',
            'Created At',
            'Updated At'
        ]);

        $sr = 1;

        DB::table('companies')

            ->when(
                !empty($filters['id']),
                fn($q) =>
                $q->where('companies.id', $filters['id'])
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

            ->select('companies.*')

            ->orderByDesc('companies.id')

            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {

                    fputcsv($handle, [
                        $sr++,
                        $row->id,
                        $row->company_name,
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
                        $row->ip_address,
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
