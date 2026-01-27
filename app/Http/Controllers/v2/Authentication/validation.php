<?php
namespace App\Http\Controllers\v2\Authentication;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class validation extends Controller
{
    use \App\Traits\ApiResponse;
    protected $validationService;

    public function __construct(\App\Services\Auth\ValidationServer $validationService)
    {
        $this->validationService = $validationService;
    }
    
    public function Loginvalidation(){
        try{
            
            $result = $this->validationService->validation();
            return $this->successResponse(
                $result['data'],
                $result['message'],
                200
            );
            
        }catch(\Exception $e){
            throw($e);
        }
    }
    
    
    public function Logout(){
        try{
            
        $result = $this->validationService->logout();
        return $this->successResponse(
            $result['data'],
            $result['message'],
            200
        );
            
        }catch(\Exception $e){
            throw($e);
        }
    }
    
}

?>