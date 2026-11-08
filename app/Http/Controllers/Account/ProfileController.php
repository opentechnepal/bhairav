<?php

namespace App\Http\Controllers\Account;

use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\DeleteAccountRequest;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Services\FileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $seo = SeoHelper::forNoIndex('Profile', route('account.profile.edit'));

        return view('account.profile.edit', [
            'user' => $request->user(),
            'seo' => $seo,
        ]);
    }

    public function update(UpdateProfileRequest $request, FileUploadService $uploader): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'phone']));

        if ($request->boolean('remove_avatar')) {
            $this->deleteLocalAvatar($user);
            $user->avatar = null;
        } elseif ($request->hasFile('avatar')) {
            $this->deleteLocalAvatar($user);
            $user->avatar = $uploader->storeImage($request->file('avatar'), 'avatars');
        }

        $user->save();

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return back()->with('success', 'Password updated.');
    }

    public function destroy(DeleteAccountRequest $request): RedirectResponse
    {
        $user = $request->user();

        $this->deleteLocalAvatar($user);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Your account has been deleted.');
    }

    protected function deleteLocalAvatar($user): void
    {
        if (! $user->isLocalAvatar()) {
            return;
        }

        Storage::disk('public')->delete($user->avatar);
    }
}
