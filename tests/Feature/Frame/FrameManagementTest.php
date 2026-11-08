<?php

use Coleus\Frame\Enums\CaptionPosition;
use Coleus\Frame\Facades\Frames;
use Coleus\Frame\Http\Controllers\FrameController;
use Coleus\Frame\Jobs\FetchFrameArtworks;
use Coleus\Frame\Models\Frame;
use Coleus\Frame\Models\FrameArtwork;
use Coleus\Users\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Queue::fake();
    $this->withoutVite();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function frameFormData(array $overrides = []): array
{
    return ['name' => 'Living room', 'search_query' => 'monet', 'sources' => ['aic', 'met'], 'interval_seconds' => 120, 'display_width' => 1920, 'display_height' => 1080, 'rotation' => 0, 'inset_top' => 0, 'inset_right' => 0, 'inset_bottom' => 0, 'inset_left' => 0, 'background_color' => '#000000', 'show_caption' => true, 'caption_position' => 'bottom-left', 'is_active' => true, ...$overrides];
}

function kioskTokenFrom(string $kioskUrl): string
{
    return basename(parse_url($kioskUrl, PHP_URL_PATH));
}

it('requires authentication', function (string $method, string $route) {
    $frame = Frame::factory()->create();
    auth()->logout();

    $this->{$method}(route($route, ['frame' => $frame]))->assertRedirect(route('login'));
})->with([
    'index' => ['get', 'frame.index'],
    'create' => ['get', 'frame.create'],
    'store' => ['post', 'frame.store'],
    'edit' => ['get', 'frame.edit'],
    'update' => ['put', 'frame.update'],
    'destroy' => ['delete', 'frame.destroy'],
    'regenerate token' => ['post', 'frame.token.regenerate'],
    'fetch' => ['post', 'frame.fetch'],
]);

it('lists only the current user frames with their artwork counts', function () {
    $mine = Frame::factory()->create(['name' => 'Office']);
    FrameArtwork::factory()->for($mine)->count(2)->create();
    $this->actingAs(User::factory()->create());
    Frame::factory()->create();
    $this->actingAs($this->user);

    $this->get(route('frame.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('frames/Index', false)
            ->has('collection.data', 1)
            ->where('collection.data.0.id', $mine->id)
            ->where('collection.data.0.name', 'Office')
            ->where('collection.data.0.artworks_count', 2)
            ->where('collection.meta.total', 1));
});

it('shows the create form with every configured source to choose from and all of them checked', function () {
    $this->get(route('frame.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('frames/Create', false)
            ->where('resource.data.id', null)
            ->where('resource.data.sources', ['aic', 'met', 'cleveland', 'smk', 'rijks'])
            ->where('resource.data.interval_seconds', 60)
            ->where('resource.data.is_active', true)
            ->where('sources.data', [
                ['label' => 'Art Institute of Chicago', 'value' => 'aic'],
                ['label' => 'The Metropolitan Museum of Art', 'value' => 'met'],
                ['label' => 'Cleveland Museum of Art', 'value' => 'cleveland'],
                ['label' => 'SMK – National Gallery of Denmark', 'value' => 'smk'],
                ['label' => 'Rijksmuseum', 'value' => 'rijks'],
            ]));
});

it('creates a frame owned by the user and shows the kiosk URL exactly once', function () {
    $response = $this->post(route('frame.store'), frameFormData());

    $frame = Frame::query()->sole();
    $response->assertRedirect(route('frame.edit', ['frame' => $frame]));
    expect($frame->only('name', 'search_query', 'sources', 'interval_seconds', 'is_active'))->toBe([
        'name' => 'Living room', 'search_query' => 'monet', 'sources' => ['aic', 'met'], 'interval_seconds' => 120, 'is_active' => true,
    ])->and($frame->users->modelKeys())->toContain($this->user->id);

    $kioskUrl = null;
    $this->get(route('frame.edit', ['frame' => $frame]))
        ->assertInertia(function (Assert $page) use (&$kioskUrl) {
            $page->whereType('kiosk_url', 'string');
            $kioskUrl = $page->toArray()['props']['kiosk_url'];
        });

    $token = kioskTokenFrom($kioskUrl);
    expect($kioskUrl)->toBe(route('frame.kiosk.show', ['token' => $token]))
        ->and($frame->token_hash)->toBe(Frames::kiosk()->hashToken($token))
        ->and($frame->token_hash)->not->toBe($token);

    $this->get(route('frame.edit', ['frame' => $frame]))
        ->assertInertia(fn (Assert $page) => $page->where('kiosk_url', null));

    auth()->logout();
    $this->get($kioskUrl)->assertOk();
});

it('stores an empty search as null', function () {
    $this->post(route('frame.store'), frameFormData(['search_query' => '  ']));

    expect(Frame::query()->sole()->search_query)->toBeNull();
});

it('saves a missing or empty display size as the configured default', function () {
    config(['frame.display' => ['width' => 1280, 'height' => 800]]);
    $data = frameFormData(['display_width' => null]);
    unset($data['display_height']);

    $this->post(route('frame.store'), $data)->assertSessionHasNoErrors();

    expect(Frame::query()->sole()->only('display_width', 'display_height'))->toBe(['display_width' => 1280, 'display_height' => 800]);
});

it('saves missing or empty insets and rotation as zero and a missing background as black and a missing caption as shown bottom left', function () {
    $data = frameFormData(['inset_top' => null, 'inset_right' => null, 'rotation' => null]);
    unset($data['inset_bottom'], $data['inset_left'], $data['background_color'], $data['show_caption'], $data['caption_position']);

    $this->post(route('frame.store'), $data)->assertSessionHasNoErrors();

    $frame = Frame::query()->sole();
    expect([$frame->inset_top, $frame->inset_right, $frame->inset_bottom, $frame->inset_left])->toBe([0, 0, 0, 0])
        ->and($frame->background_color)->toBe('#000000')
        ->and($frame->rotation)->toBe(0)
        ->and($frame->show_caption)->toBeTrue()
        ->and($frame->caption_position)->toBe(CaptionPosition::BottomLeft);
});

it('validates the frame', function (array $data, string $error) {
    $this->post(route('frame.store'), frameFormData($data))->assertSessionHasErrors($error);

    expect(Frame::query()->count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'long name' => [['name' => str_repeat('a', 256)], 'name'],
    'long search' => [['search_query' => str_repeat('a', 256)], 'search_query'],
    'interval too short' => [['interval_seconds' => 9], 'interval_seconds'],
    'interval too long' => [['interval_seconds' => 86_401], 'interval_seconds'],
    'interval not a number' => [['interval_seconds' => 'soon'], 'interval_seconds'],
    'display too narrow' => [['display_width' => 319], 'display_width'],
    'display too tall' => [['display_height' => 7681], 'display_height'],
    'display not an integer' => [['display_width' => 'wide'], 'display_width'],
    'unknown rotation' => [['rotation' => 45], 'rotation'],
    'negative inset' => [['inset_top' => -1], 'inset_top'],
    'inset too large' => [['inset_right' => 1001], 'inset_right'],
    'inset not an integer' => [['inset_bottom' => 1.5], 'inset_bottom'],
    'unknown caption position' => [['caption_position' => 'middle-center'], 'caption_position'],
    'caption not boolean' => [['show_caption' => 'maybe'], 'show_caption'],
    'background not a hex colour' => [['background_color' => 'red'], 'background_color'],
    'background too short' => [['background_color' => '#fff'], 'background_color'],
    'active not boolean' => [['is_active' => 'maybe'], 'is_active'],
    'missing sources' => [['sources' => null], 'sources'],
    'no sources' => [['sources' => []], 'sources'],
    'sources not a list' => [['sources' => 'aic'], 'sources'],
    'unknown source' => [['sources' => ['aic', 'louvre']], 'sources.1'],
    'repeated source' => [['sources' => ['aic', 'aic']], 'sources.0'],
]);

it('edits and updates a frame without exposing the token', function () {
    $frame = Frame::factory()->create();
    $tokenHash = $frame->token_hash;

    $this->get(route('frame.edit', ['frame' => $frame]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('frames/Edit', false)
            ->where('resource.data.id', $frame->id)
            ->where('resource.data.sources', ['aic'])
            ->has('sources.data', 5)
            ->missing('resource.data.token_hash')
            ->where('kiosk_url', null));

    $this->from(route('frame.edit', ['frame' => $frame]))
        ->put(route('frame.update', ['frame' => $frame]), frameFormData(['name' => 'Hallway', 'sources' => ['cleveland'], 'display_width' => 1080, 'display_height' => 1920, 'rotation' => 270, 'inset_top' => 30, 'inset_right' => 20, 'inset_bottom' => 40, 'inset_left' => 10, 'background_color' => '#F4F1EA', 'show_caption' => false, 'caption_position' => 'top-right', 'is_active' => false]))
        ->assertRedirect(route('frame.edit', ['frame' => $frame]));

    $frame->refresh();
    expect($frame->name)->toBe('Hallway')
        ->and($frame->sources)->toBe(['cleveland'])
        ->and([$frame->inset_top, $frame->inset_right, $frame->inset_bottom, $frame->inset_left])->toBe([30, 20, 40, 10])
        ->and($frame->background_color)->toBe('#f4f1ea')
        ->and($frame->rotation)->toBe(270)
        ->and($frame->show_caption)->toBeFalse()
        ->and($frame->caption_position)->toBe(CaptionPosition::TopRight)
        ->and($frame->only('display_width', 'display_height'))->toBe(['display_width' => 1080, 'display_height' => 1920])
        ->and($frame->is_active)->toBeFalse()
        ->and($frame->token_hash)->toBe($tokenHash);
});

it('replaces the artworks when a setting that picks them changes', function (array $change) {
    $frame = Frame::factory()->create(['sources' => ['aic'], 'search_query' => 'monet']);
    $newest = FrameArtwork::factory()->for($frame)->count(2)->create()->last();

    $this->put(route('frame.update', ['frame' => $frame]), frameFormData(['sources' => ['aic'], 'search_query' => 'monet', ...$change]));

    Queue::assertPushed(FetchFrameArtworks::class, fn (FetchFrameArtworks $job) => $job->frame->is($frame) && $job->replaceUpTo === $newest->id);
})->with([
    'sources' => [['sources' => ['met']]],
    'search' => [['search_query' => 'degas']],
    'display width' => [['display_width' => 1080]],
    'display height' => [['display_height' => 1920]],
]);

it('keeps the artworks when only how they are shown changes', function () {
    $frame = Frame::factory()->create(['sources' => ['aic'], 'search_query' => 'monet']);
    FrameArtwork::factory()->for($frame)->create();

    $this->put(route('frame.update', ['frame' => $frame]), frameFormData([
        'sources' => ['aic'], 'search_query' => 'monet', 'name' => 'Hallway', 'interval_seconds' => 30, 'rotation' => 90,
        'inset_top' => 30, 'background_color' => '#ffffff', 'show_caption' => false, 'caption_position' => 'top-right', 'is_active' => false,
    ]))->assertSessionHasNoErrors();

    Queue::assertNothingPushed();
});

it('regenerates the token, invalidating the old kiosk URL', function () {
    $oldToken = Frames::kiosk()->generateToken();
    $frame = Frame::factory()->withToken($oldToken)->create();

    $this->post(route('frame.token.regenerate', ['frame' => $frame]))
        ->assertRedirect(route('frame.edit', ['frame' => $frame]))
        ->assertSessionHas(FrameController::TOKEN_FLASH_KEY);

    $newToken = session(FrameController::TOKEN_FLASH_KEY);
    expect($frame->refresh()->token_hash)->toBe(Frames::kiosk()->hashToken($newToken))
        ->and($newToken)->not->toBe($oldToken)
        ->and($frame->users->modelKeys())->toContain($this->user->id);

    auth()->logout();
    $this->get(route('frame.kiosk.show', ['token' => $oldToken]))->assertNotFound();
    $this->get(route('frame.kiosk.show', ['token' => $newToken]))->assertOk();
});

it('queues a fetch now and stays on the list', function () {
    Queue::fake();
    $frame = Frame::factory()->create();

    $this->from(route('frame.index'))
        ->post(route('frame.fetch', ['frame' => $frame]))
        ->assertRedirect(route('frame.index'));

    Queue::assertPushed(FetchFrameArtworks::class, fn (FetchFrameArtworks $job) => $job->frame->is($frame));
});

it('updates a frame from the list and stays on the list', function () {
    $frame = Frame::factory()->create(['is_active' => true]);

    $this->from(route('frame.index'))
        ->put(route('frame.update', ['frame' => $frame]), frameFormData(['is_active' => false]))
        ->assertRedirect(route('frame.index'));

    expect($frame->fresh()->is_active)->toBeFalse();
});

it('deletes a frame with its artworks and files', function () {
    Storage::fake(config('frame.disk'));
    $frame = Frame::factory()->create();
    FrameArtwork::factory()->for($frame)->create();
    Storage::disk(config('frame.disk'))->put("frame/{$frame->id}/1.jpg", 'x');

    $this->delete(route('frame.destroy', ['frame' => $frame]))->assertRedirect(route('frame.index'));

    expect(Frame::query()->count())->toBe(0)->and(FrameArtwork::query()->count())->toBe(0);
    Storage::disk(config('frame.disk'))->assertMissing("frame/{$frame->id}");
});

it('hides other users frames', function (string $method, string $route) {
    Queue::fake();
    $this->actingAs(User::factory()->create());
    $theirs = Frame::factory()->create();
    $this->actingAs($this->user);

    $this->{$method}(route($route, ['frame' => $theirs]), frameFormData())->assertNotFound();

    expect($theirs->fresh())->not->toBeNull();
    Queue::assertNothingPushed();
})->with([
    'edit' => ['get', 'frame.edit'],
    'update' => ['put', 'frame.update'],
    'destroy' => ['delete', 'frame.destroy'],
    'regenerate token' => ['post', 'frame.token.regenerate'],
    'fetch' => ['post', 'frame.fetch'],
]);
