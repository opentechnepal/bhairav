<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeleteAccountRequest;
use App\Http\Requests\Api\ProfilePasswordUpdateRequest;
use App\Http\Requests\Api\ProfileUpdateRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function update(ProfileUpdateRequest $request)
    {
        $validated = $request->validated();

        $user = $request->user();
        $user->fill($validated);
        $user->save();

        return ApiResponse::success(new UserResource($user));
    }

    public function updatePassword(ProfilePasswordUpdateRequest $request)
    {
        $user = $request->user();
        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return ApiResponse::success(['message' => 'Password updated.']);
    }

    public function destroy(DeleteAccountRequest $request)
    {
        $user = $request->user();

        $this->deleteLocalAvatar($user);

        $user->tokens()->delete();
        $user->delete();

        return ApiResponse::success(['message' => 'Your account has been deleted.']);
    }

    protected function deleteLocalAvatar($user): void
    {
        if (! $user->isLocalAvatar()) {
            return;
        }

        Storage::disk('public')->delete($user->avatar);
    }
}
