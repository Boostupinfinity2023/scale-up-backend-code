<?php

namespace App\Services\Auth;
use App\Models\company\companyModule;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Exception;

class LogoutService
{
  /**
   * Handle LogoutService.
   *
   * @param array $data
   * @return array
   * @throws Exception
   */
  public function logoutUser(array $data)
  {
    DB::beginTransaction();
    try {
      $data['ip_address'] = request()->ip();
      $insertCompany = companyModule::create($data);
      DB::commit();
      return [
        'status' => 'success',
        'message' => 'Company created successfully.',
        'data' => $insertCompany
      ];
    } catch (Exception $e) {
      DB::rollBack();
      return [
        'status' => 'error',
        'message' => 'Failed to create company.',
        'error' => $e->getMessage()
      ];
    }
  }
}