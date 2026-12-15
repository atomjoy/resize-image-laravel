<?php

namespace App\Http\Controllers\Auth;

use Exception;
use App\Http\Controllers\Controller;
use App\Events\UploadAvatar;
use App\Exceptions\JsonException;
use App\Http\Requests\Auth\UploadAvatarRequest;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Intervention\Image\ImageManager;

class UploadAvatarController extends Controller
{
	function index(UploadAvatarRequest $request)
	{
		// Validate
		// request()->validate(['avatar' => 'required|image|mimes:jpeg,png,jpg|max:2048']);
		// Save
		// $path = $request->file('avatar')->storeAs('avatars', $filename, 'public');
		// Save with request
		// $path = Storage::putFileAs('avatars', $request->file('avatar'), $filename);

		try {
			$user =  Auth::user();

			$filename = $user->id . '.webp';

			$path = 'avatars/' . $filename;

			$image = ImageManager::gd()
				->read($request->file('avatar'))
				->resize(
					config('default.avatar_resize_pixels', 256),
					config('default.avatar_resize_pixels', 256)
				)->toWebp();

			Storage::put($path, (string) $image);

			$data = ['avatar' => $path];

			$profile = $user->fresh(['profile'])->profile;

			if ($profile == null) {
				$data = [
					'avatar' => $path,
					'name' => $user->name ?? 'Guest',
					'username' => uniqid('user.'),
				];
			}

			Profile::updateOrCreate([
				'user_id' => $user->id
			], $data);

			UploadAvatar::dispatch(Auth::user(), $path);

			return response()->json([
				'message' => __('upload.avatar.success'),
				'avatar' => $path,
			], 200);
		} catch (Exception $e) {
			report($e);
			throw new JsonException(__('upload.avatar.error'), 422);
		}
	}
}