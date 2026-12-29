<?php

namespace App\Http\Controllers\Admin\RolePermission;

use App\Http\Controllers\Controller;
use App\Models\ApiBaseMethod;
use App\User;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SmResetPasswordController extends Controller
{
    public function resetStudentPassword(Request $request)
    {
        /*
        try {
        */
        if ($request->new_password== '') {
            if (ApiBaseMethod::checkUrl($request->fullUrl())) {
                return ApiBaseMethod::sendError('New Password and id field are required');
            }

            return redirect()->with('message-dander', 'New Password field is required');
        }

        $password = Hash::make($request->new_password);
        $user = User::find($request->id);
        $authUser = Auth::user();

        $allowed = $user && $authUser && (
            (int) $authUser->id === (int) $user->id
            || (int) $authUser->role_id === 1
            || (($authUser->is_administrator === 'yes' || (int) $authUser->role_id === 5)
                && (int) $authUser->school_id === (int) $user->school_id)
        );

        if (! $allowed) {
            if (ApiBaseMethod::checkUrl($request->fullUrl())) {
                return ApiBaseMethod::sendError('You are not authorized to perform this action');
            }

            return redirect()->back()->with('message-danger', 'You are not authorized to perform this action');
        }

        $user->password = $password;
        $result = $user->save();

        if (ApiBaseMethod::checkUrl($request->fullUrl())) {
            if ($result) {
                return ApiBaseMethod::sendResponse(null, 'Password reset has been successfully');
            }

            return ApiBaseMethod::sendError('Something went wrong, please try again');

        }
        if ($result) {
            Toastr::success('Password reset has been successfully', 'Success');

            return redirect()->back();
        }
        Toastr::error('Operation Failed', 'Failed');

        return redirect()->back();

        /*
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }
}
