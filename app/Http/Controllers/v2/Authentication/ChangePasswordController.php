<?php

namespace App\Http\Controllers\v2\Authentication;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Traits\ApiResponse;

class ChangePasswordController extends Controller
{
    use ApiResponse;

    /**
     * Change the user's password.
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'old_password' => 'required',
            'new_password' => 'required|min:8',
            'confirm_password' => 'required|same:new_password',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $user = $request->user();

        // Check if the old password matches
        if (!Hash::check($request->old_password, $user->password)) {
            return $this->errorResponse('Old password does not match.', 400);
        }

        // Update the user's password
        $user->password = Hash::make($request->new_password);
        $user->save();

        return $this->successResponse([], 'Password changed successfully.', 200);
    }
}