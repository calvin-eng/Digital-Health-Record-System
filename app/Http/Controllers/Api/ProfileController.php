<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function uploadProfilePicture(Request $request)
    {
        $request->validate([
            'profile_picture' => 'required|image|max:2048',
        ]);

        $user = $request->user();

        $path = $request->file('profile_picture')->store('avatars', 'public');

        $user->avatar = $path;
        $user->save();

        $avatarUrl = url('storage/' . $path);

        return response()->json([
            'avatar_url' => $avatarUrl,
            'message'    => 'Profile picture updated successfully.',
        ]);
    }
}
