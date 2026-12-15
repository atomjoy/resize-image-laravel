# Resize images with Intervention Image v4 and v3 in Laravel Storage

Upload, Resize and Save images with Intervention Image v4 / v3 in Laravel Storage. Test UploadedFile::fake() with real image file.

## Upload form

```html
<form action="/upload/avatar" method="post" enctype="multipart/form-data">
	@csrf
	<label>Image</label>
	<input type="file" name="image">
	<input type="submit" name="submit" value="Upload">
</form>
```

## Upload Form Vue

```ts
<script setup>
import { useForm } from '@inertiajs/vue3'

const form = useForm({
    image: null,
})

function submit() {
    form.post('/upload/avatar', {
        forceFormData: true,
        onSuccess: () => form.reset('image'),
    })
}
</script>

<template>
    <form @submit.prevent="submit">
        <label for="image">Image</label>
        <input
            id="image"
            type="file"
            accept="image/*"
            @input="form.image = $event.target.files[0]"
        />

        <div v-if="form.errors.image" style="color: red;">
            {{ form.errors.image }}
        </div>

        <progress v-if="form.progress" :value="form.progress.percentage" max="100">
            {{ form.progress.percentage }}%
        </progress>

        <button type="submit" :disabled="form.processing">
            {{ form.processing ? 'Wysyłanie...' : 'Upload' }}
        </button>
    </form>
</template>
```

## Upload form Vue Ts

```ts
<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

interface AvatarForm {
    image: File | null
}

const fileInput = ref<HTMLInputElement | null>(null)

const form = useForm<AvatarForm>({
    image: null,
})

function handleFileChange(event: Event): void {
    const target = event.target as HTMLInputElement
    form.image = target.files?.[0] ?? null
}

function submit(): void {
    form.post('/upload/avatar', {
        forceFormData: true,
        onSuccess: () => {
            form.reset('image')
            if (fileInput.value) {
                fileInput.value.value = ''
            }
        },
    })
}
</script>

<template>
    <form @submit.prevent="submit">
        <label for="image">Image</label>
        <input
            ref="fileInput"
            id="image"
            type="file"
            accept="image/*"
            @change="handleFileChange"
        />

        <div v-if="form.errors.image" style="color: red;">
            {{ form.errors.image }}
        </div>

        <progress v-if="form.progress" :value="form.progress.percentage" max="100">
            {{ form.progress.percentage }}%
        </progress>

        <button type="submit" :disabled="form.processing || !form.image">
            {{ form.processing ? 'Wysyłanie...' : 'Upload' }}
        </button>
    </form>
</template>
```

## Storage Upload Laravel 13 Intervention v4

W Laravel 13 instaluj `composer require intervention/image:^4.0` i wtedy możesz tak.

- Obróbka obrazów. W nowszych wersjach Laravela (od wersji 13) możesz też skorzystać z wbudowanej fasady Illuminate\Support\Facades\Image, aby przed zapisem zmienić rozmiar lub przekonwertować plik do formatu WebP (np. `$request->image('image')->cover(400, 400)->toWebp()`).
- Wyświetlanie zapisanego pliku. Aby wyświetlić obrazek w dowolnym widoku, użyj funkcji pomocniczej `asset('storage/' . $path)` lub `Storage::url($path)`.
- Jeśli chcesz nadać plikowi konkretną nazwę zamiast losowego ciągu znaków, użyj metody `storeAs('images', 'nowa-nazwa.jpg', 'public')`.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ImageController extends Controller
{
	public function create()
	{
		return view('upload');
	}
	
	public function store(Request $request)
	{
		// Validate
		$request->validate([
			'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
		]);
		
		// Plik idzie do storage/app/public/images (unikalna nazwa)
		$path = $request->file('image')->store('images', 'public');
		
		// Avatar webp
		$path = $request->image('image')
			->orient()                        // Poprawia obrót na podstawie danych EXIF (np. ze smartfona)
			->cover(400, 400)                 // Przycina i skaluje do kwadratu 400x400 px
			->toWebp()                        // Konwertuje format do .webp
			->quality(100)                    // Opcjonalnie: ustawia jakość kompresji (domyślnie 80)
			->storePublicly('images', 'public'); // Zapisuje w storage/app/public/images z unikalną nazwą .webp
		
		// Z własną nazwą webp
		$path = $request->image('image')
			->scaleDown(width: 1200)
			->toWebp()
			->quality(100)
			->storePubliclyAs('images', 'super-avatar.webp', 'public');
		
		// Różne rozmiary
		$source = $request->image('image')->orient();		
		$thumbPath = $source->cover(200, 200)->toWebp()->quality(100)->storePublicly('images/thumbs', 'public');
		$fullPath  = $source->scaleDown(width: 1200)->toWebp()->quality(100)->storePublicly('images/full', 'public');

		// Prywatne pliki unikalna nazwa
		$path = $request->image('image')
			->orient()
			->scaleDown(width: 1200)
			->toWebp()
			->quality(100)
			->store('images', 'local'); // Private files get with /image/...

		// Prywatne pliki własna nazwa
		$filename = 'avatar-' . time() . '.webp';		
		$path = $request->image('image')
			->orient()
			->scaleDown(width: 1200)
			->toWebp()
			->quality(100)
			->storeAs('images', $filename, 'local'); // Private files get with /image/...
		
		// Zapis do db
		// Post::create(['image' => $path]);
		
		return back()
			->with('success', 'Obraz został pomyślnie przesłany!')
			->with('path', $path);
	}
}
```

### Display Images (Private / local)

Kiedy zapisujesz z `->store('images', 'local')` lub `->store('images')`  pliki są prywatne i trafiają do `storage/app/private/images`.

```php
// Show images
Route::get('/image/{path}', [ImageController::class, 'show'])
	->where('path', '.*');
	// Opcjonalnie
	// ->middleware('auth') 
	// ->name('image.show');

// ImageController
public function show(string $path)
{
    // Sprawdź, czy plik istnieje na dysku 'local'
    if (!Storage::disk('local')->exists($path)) {
        abort(404);
    }

    // Opcjonalnie: sprawdź tutaj, czy zalogowany użytkownik ma prawo zobaczyć to zdjęcie

    // Zwróć plik bezpośrednio do przeglądarki (wyświetli się w tagu <img src="/image/images/filename.webp">)
    return Storage::disk('local')->response($path); // 
}
```

## Cast attribute

Zamiast globalnie można dodać atrybuty lokalnie w kontrolerach z $posts = Post::all()->append('image_path');

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
	// Dodaj globalnie do modelu (wymagane)
	protected $appends = [
		'image_path',
	];

	/**
	 * Automatycznie dodaje '/image/' przy odczycie oraz wycina '/image/' przy zapisie.
	 */
	protected function imagePath(): Attribute
	{
		return Attribute::make(
			get: fn (mixed $value, array $attributes) => ! empty($attributes['image'])
				? '/image/' . ltrim($attributes['image'], '/')
				: null,
	
			set: fn (?string $value) => [
				'image' => $value ? Str::after(ltrim($value, '/'), 'image/') : null,
			],
		);
	}
	
	/**
	 * Dodaje '/image/' przy odczycie oraz wycina '/image/' przy zapisie atrybutu image.
	 */
	protected function image(): Attribute
	{
		return Attribute::make(
			get: fn (?string $value) => $value ? '/image/' . ltrim($value, '/') : null,
			set: fn (?string $value) => $value ? Str::after(ltrim($value, '/'), 'image/') : null,
		);
	}
}
```

# Laravel 13 Intervention Image v3 (old samples)

```sh
composer require intervention/image:^3.0
```

## Change default disk (public, ftp, sftp, s3)

Here you will set the **disk** where our files will be saved by the **Storage::put()** method and from where they will be downloaded by the **Storage::get()** or **Storage::download()** methods. !!! Do not use the **Storage::disk('public')** method when saving files!!!

```env
# Edit .env file in Laravel.

# Private files default setting (storage/app/private)
FILESYSTEM_DISK=local

# For local server public diectory (storage/app/public)
FILESYSTEM_DISK=public

# For local or remote ftp server with ssl (works well, config in StorageFtpProvider.php)
FILESYSTEM_DISK=ftp
```

## Link storage to public

If you want to make **public disk** uploaded files accessible from the web, you should create a symbolic link from directory **storage/app/public** to target **public/storage** directory.

```sh
php artisan storage:link
```

## Upload, Resize, Scale and Crop Images

This is how we save files with the Storage class to (public, ftp, sftp, s3).

```php
<?php

use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

$user =  Auth::user();
$path = 'media/avatars/' . $user->id . '.webp';

// Resize uploaded image
$image = (new ImageManager(new Driver()))->read($request->file('image'))->resize(256,256)->toWebp();

// Scale proportionally uploaded image
$image = (new ImageManager(new Driver()))->read($request->file('image'))->scale(256)->toWebp();

// Crop uploaded image from center
$image = (new ImageManager(new Driver()))->read($request->file('image'))		
	->crop(config('default.banner_width', 1920), config('default.banner_height', 540), 0, 0, position: 'center-center')
	->toWebp();

// Save file with Storage class
Storage::put($path, (string) $image);

// Save with Intervention localy private file (only example don't use here)
// $image->save(storage_path('private/avatars/abcxyz.webp'));
```

## Display Images from Laravel Storage (public or remote)

Here's how you can access files using the Storage class (exampe file **ShowImage.php**). 

### Get image url

You may use the url method to get the URL for a given file. If you are using the public disk, this will typically just prepend /storage to the given path and return a relative URL to the file. If you are using the s3 driver, the fully qualified remote URL will be returned.

```php
// For javascript onerror method
Route::get('img/url', function() {	
	return Storage::url(request('path'));	
	return Storage::temporaryUrl(request('path'), now()->addMinutes(5));
});
```

### Get image from storage

Here's how to get the content of file from a public disk, ftp, sftp or s3 server.

```php
<?php
	
// Display image from html
// <img src="image/show?path=media/avatars/1.webp">
	
// Display image with path from img/show route
Route::get('img/show', function() {	
	$path = request('path');
	
	try {
		// From storage (check null or use Throwable)
		if ($path != null && Storage::exists($path)) {
			return Storage::response($path);
		}
	} catch(\Throwable $e) {		
		return response()->file(public_path('/default/error.webp'));
	}	
	return response()->file(public_path('/default/default.webp'));
}

// Display image from html
// <img src="image/media/avatars/1.webp">
		   
// Display with route param /image/{media/avatars/1.webp}
Route::get('/image/{path}', function ($path) {
	try {
		if ($path != null && Storage::exists($path)) {
			return Storage::response($path);
		}
	} catch (\Throwable $e) {
		return response()->file(public_path('/default/error.webp'));
	}
	return response()->file(public_path('/default/default.webp'));
})->where('path', '.*');
```

### Get image from storage resize with watermark

```php
<?php
	
// Public path from db
$path = 'media/avatras/1.webp';

// Get image content from storage and then display from server
$content = Storage::get($path);
return response($content)->header('Content-Type', 'image/webp');

// Get from storage scale add watermark and display
$width = request()->integer('size');	   
$image = (new ImageManager(new Driver()))
	->read(Storage::get($path))
	->scale(width: $width)
	->place('images/watermark.png', 'bottom-right');	   
$encoded = $image->toWebp();	   
return response($encoded)->header('Content-Type', 'image/webp');

// Get and display file from local disk
return response(file_get_contents(storage_path('app/private/foto/secret.webp'))->header('Content-Type', 'image/webp');
```

## Cache image from ftp Storage

```php
<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/img/cache', function ($path = 'avatar.webp') {
	
	// Change default disk dynamically (local, public, ftp, s3)
	// config('filesystem.default', 'ftp');
	
	// Check file
	if (Storage::has($path)) {
		// Cache image from storage
		$img = Cache::store('file')->remember(md5($path), now()->addMinutes(15), function () use ($path) {
			// Get file content
			return Storage::get($path);
		});
	} else {
		// Default image
		return response()->file(public_path('/default/error.webp'));
	}
	// Display image
	return response($img)->header('Content-Type', 'image/webp');
});
```

## Download files with Storage

Force file download in browser.

```php
// Download file from storage
return Storage::download('orders.webp');
return Storage::download('file.webp', $name, $headers);
		
// Download private file from local server
return response()->download(storage_path('app/private/foto/secret.webp'));
```

## Save pdf, csv

```php
<?php

// Manually specify a filename
$path = Storage::putFileAs('docs', $request->file('file'), 'policy.pdf');
```

## Validate image

```php
<?php
use Illuminate\Validation\Rule;

// Max size in KB (bail for stop on first error, sometimes for validate if exists in request)
$validated = request()->validate([
	'avatar' => [
		'required|image|mimes:webp,jpeg,png,jpg,gif|max:2048',
		'dimensions:min_width=100,min_height=100,max_width=500,max_height=500'
	],
	'image' => [
		'bail',
		'sometimes|image',
		Rule::file()->types(['webp', 'jpeg', 'jpg', 'png', 'gif'])->max(2 * 1024),
		Rule::dimensions()->maxWidth(1920)->maxHeight(1080),
	]
]);
```

## Test image upload

Test image upload with real file

```php
<?php

$disk = config('filesystems.default', 'public');

Storage::fake($disk);

$response = $this->postJson('/web/api/upload/avatar', [    
    'avatar' => UploadedFile::fake()->createWithContent('avatar.webp', file_get_contents(base_path('tests\Dev\image\fake.webp'))),
     // 'avatar' => UploadedFile::fake()->image('avatar.webp', 200, 200),
]);

$response->assertStatus(200)->assertJson([
    'message' => 'Avatar has been uploaded.',
    'avatar' => 'avatars/' . $user->id . '.webp'
]);
```

## Links
- https://gist.github.com/atomjoy/04991ab6fdd74565bdd9463f06bd4dfc#file-showimage-php
- https://gist.github.com/atomjoy/04991ab6fdd74565bdd9463f06bd4dfc#file-storageftpprovider-php
- https://image.intervention.io/v3/basics/image-output#handling-of-encoded-image-data
- https://laravel.com/docs/12.x/validation#manually-creating-validators
- https://laravel.com/docs/12.x/filesystem
- https://laravel.com/docs/12.x/filesystem#ftp-driver-configuration
