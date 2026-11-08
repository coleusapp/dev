<?php

use Coleus\Frame\Models\Frame;
use Coleus\Frame\Models\FrameArtwork;
use Coleus\Users\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('frame.disk'));
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->frame = Frame::factory()->inactive()->create([
        'interval_seconds' => 90, 'inset_top' => 30, 'rotation' => 270, 'background_color' => '#f4f1ea', 'show_caption' => false,
    ]);
});

it('requires authentication', function (string $route) {
    auth()->logout();

    $this->get(route($route, ['frame' => $this->frame, 'artwork' => 1]))->assertRedirect(route('login'));
})->with(['frame.preview', 'frame.preview.next', 'frame.preview.image']);

it('renders the kiosk page with the frame settings, even when the frame is inactive', function () {
    $this->get(route('frame.preview', ['frame' => $this->frame]))
        ->assertOk()
        ->assertSee(route('frame.preview.next', ['frame' => $this->frame], false), false)
        ->assertSee('<body style="background: #f4f1ea;">', false)
        ->assertSee('<div id="screen" class="rotation-270">', false)
        ->assertSee('top: 30px;', false);
});

it('returns the next artwork with a preview image URL, without counting it as shown', function () {
    $artwork = FrameArtwork::factory()->for($this->frame)->create();

    $this->getJson(route('frame.preview.next', ['frame' => $this->frame]))
        ->assertOk()
        ->assertJson([
            'id' => $artwork->id,
            'image_url' => route('frame.preview.image', ['frame' => $this->frame, 'artwork' => $artwork->id], false),
            'interval_seconds' => 90,
            'rotation' => 270,
            'show_caption' => false,
        ]);

    expect($artwork->refresh()->last_shown_at)->toBeNull();
});

it('returns 204 when the frame has no artworks', function () {
    $this->getJson(route('frame.preview.next', ['frame' => $this->frame]))->assertNoContent();
});

it('streams the frame own artwork image', function () {
    $artwork = FrameArtwork::factory()->for($this->frame)->create(['path' => 'frame/1/1.jpg']);
    Storage::disk(config('frame.disk'))->put('frame/1/1.jpg', 'jpeg-bytes');

    $response = $this->get(route('frame.preview.image', ['frame' => $this->frame, 'artwork' => $artwork->id]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');

    expect($response->streamedContent())->toBe('jpeg-bytes');
});

it('refuses another frame artwork image', function () {
    $other = FrameArtwork::factory()->create(['path' => 'frame/2/1.jpg']);
    Storage::disk(config('frame.disk'))->put('frame/2/1.jpg', 'jpeg-bytes');

    $this->get(route('frame.preview.image', ['frame' => $this->frame, 'artwork' => $other->id]))->assertNotFound();
});

it('hides other users frames', function (string $route) {
    $this->actingAs(User::factory()->create());
    $theirs = Frame::factory()->create();
    $artwork = FrameArtwork::factory()->for($theirs)->create(['path' => 'frame/3/1.jpg']);
    Storage::disk(config('frame.disk'))->put('frame/3/1.jpg', 'jpeg-bytes');
    $this->actingAs($this->user);

    $this->get(route($route, ['frame' => $theirs, 'artwork' => $artwork->id]))->assertNotFound();
})->with(['frame.preview', 'frame.preview.next', 'frame.preview.image']);
