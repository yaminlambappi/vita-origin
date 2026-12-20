<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(protected FileUploadService $fileUploadService) {}

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'userid' => 'required|string|max:40',
            'password' => 'required|string',
            'device_data' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->error('The given data was invalid', $validator->errors(), 422);
        }

        $user = User::query()
            ->where('userid', $request->userid)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->error('Invalid User ID or Password', null, 401);
        }

        if (! $user->is_active) {
            return response()->error('User deactivated. Contact system admin', null, 401);
        }

        if (app()->isProduction()) {
            $user->tokens()->delete();
        }

        $token = $user->createToken($request->device_data);

        $user->last_login = now();
        $user->save();

        $user->load('role:id,title,slug');

        return response()->success([
            'user' => $user,
            'token' => $token->plainTextToken,
        ], 'Successfully logged in');
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->success(['success' => 'success'], 'Successfully logged out');
    }

    public function profile(Request $request)
    {
        $user = $request->user()->load('role:id,title,slug');

        return response()->success(['user' => $user], 'User data found');
    }

    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'gender' => 'nullable|integer|in:1,2,3',
            'dob' => 'nullable|date|before:today',
            'phone' => ['nullable', 'regex:/^01[0-9]{9}$/'],
            'address' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->error('The given data was invalid', $validator->errors(), 422);
        }

        $request->user()->update(array_filter($validator->validated(), fn ($value) => $value !== null));

        return response()->success(null, 'Profile updated successfully.');
    }

    public function updateProfilePhoto(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'profile_photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->error('The given data was invalid', $validator->errors(), 422);
        }

        $request->user()->update([
            'photo' => $this->fileUploadService->upload('profile_photo', 'user'),
        ]);

        return response()->success(null, 'Profile photo updated successfully.');
    }

    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:6',
            'confirm_new_password' => 'required|same:new_password',
        ]);

        if ($validator->fails()) {
            return response()->error('The given data was invalid', $validator->errors(), 422);
        }

        $user = $request->user();

        if (! Hash::check($request->old_password, $user->password)) {
            return response()->error('The old password is incorrect.', null, 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
            'is_password_changed' => 1,
        ]);

        $user->tokens()->delete();

        return response()->success(null, 'Password changed successfully. Please log in again.');
    }
}
