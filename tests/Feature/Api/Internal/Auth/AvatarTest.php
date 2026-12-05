<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake(config('filesystems.default')));

it('saves an uploaded picture on the default disk and serves it from its link', function () {
    $user = User::factory()->create(['avatar' => null]);

    $url = $this->actingAs($user, 'api')
        ->postJson('/api/v1/user/avatar', ['avatar' => UploadedFile::fake()->image('me.png')])
        ->assertOk()
        ->json('data.user.avatar');

    $path = $user->refresh()->avatar;

    Storage::assertExists($path);
    expect($url)->toBe(route('avatars.show', ['file' => basename($path)]));

    $this->get($url)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

it('removes the old picture when a new one is uploaded, and the new one when it is deleted', function () {
    $user = User::factory()->create(['avatar' => null]);
    $this->actingAs($user, 'api')->postJson('/api/v1/user/avatar', ['avatar' => UploadedFile::fake()->image('first.png')]);
    $first = $user->refresh()->avatar;

    $this->actingAs($user, 'api')->postJson('/api/v1/user/avatar', ['avatar' => UploadedFile::fake()->image('second.png')]);
    $second = $user->refresh()->avatar;

    Storage::assertMissing($first);
    Storage::assertExists($second);

    $this->actingAs($user, 'api')->deleteJson('/api/v1/user/avatar')->assertOk();

    Storage::assertMissing($second);
    expect($user->refresh()->avatar)->toBeNull();
});

it('serves only existing pictures from the avatar folder', function () {
    Storage::put('exports/private.png', 'secret');

    $this->get('/api/v1/public/avatars/missing.png')->assertNotFound();
    $this->get('/api/v1/public/avatars/..%2Fexports%2Fprivate.png')->assertNotFound();
});
