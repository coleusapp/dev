<?php

use Coleus\Frame\Data\ArtworkData;
use Coleus\Frame\Sources\NationalGalleryOfDenmarkSource;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** @param  list<array<string, mixed>>  $items */
function fakeSmk(array $items, ?int $found = null): void
{
    Http::preventStrayRequests();

    Http::fake([
        config('frame.smk.api_url').'/art/search/*' => fn (Request $request) => Http::response([
            'found' => $found ?? count($items),
            'items' => $request['rows'] === 1 ? array_slice($items, 0, 1) : $items,
        ]),
    ]);
}

function smkItem(int $id, array $overrides = []): array
{
    return [
        'id' => "{$id}_object",
        'titles' => [['title' => "Painting {$id}", 'language' => 'engelsk']],
        'production' => [['creator' => "Artist {$id}"]],
        'production_date' => [['period' => '1842']],
        'image_iiif_id' => "https://iip.smk.dk/iiif/jp2/{$id}.tif.jp2",
        'image_thumbnail' => "https://iip-thumb.smk.dk/iiif/jp2/{$id}.tif.jp2/full/!1024,/0/default.jpg",
        ...$overrides,
    ];
}

it('returns paintings with a bounded IIIF image, falling back to the thumbnail', function () {
    fakeSmk([
        smkItem(1),
        smkItem(2, ['image_iiif_id' => null]),
        smkItem(3, ['image_iiif_id' => null, 'image_thumbnail' => null]),
        smkItem(4, ['titles' => [], 'production' => [], 'production_date' => []]),
    ]);

    $artworks = new NationalGalleryOfDenmarkSource()->search(null, 4);

    expect($artworks->all())->toEqual([
        new ArtworkData(1, 'Painting 1', 'Artist 1', '1842', 'https://iip.smk.dk/iiif/jp2/1.tif.jp2/full/!3000,3000/0/default.jpg'),
        new ArtworkData(2, 'Painting 2', 'Artist 2', '1842', 'https://iip-thumb.smk.dk/iiif/jp2/2.tif.jp2/full/!1024,/0/default.jpg'),
        new ArtworkData(4, 'Untitled', null, null, 'https://iip.smk.dk/iiif/jp2/4.tif.jp2/full/!3000,3000/0/default.jpg'),
    ]);
});

it('searches public domain paintings with an image, in English', function (?string $query, string $keys) {
    fakeSmk([smkItem(1)]);

    new NationalGalleryOfDenmarkSource()->search($query, 5);

    Http::assertSent(fn (Request $request) => $request['rows'] === 5
        && $request['keys'] === $keys
        && $request['filters'] === '[public_domain:true],[has_image:true],[object_names:painting]'
        && $request['lang'] === 'en');
})->with([
    'with a query' => ['monet', 'monet'],
    'without a query' => [null, '*'],
]);

it('keeps the random offset inside the results', function () {
    fakeSmk([smkItem(1)], found: 30);

    new NationalGalleryOfDenmarkSource()->search(null, 20);

    Http::assertSent(fn (Request $request) => $request['rows'] === 20 && $request['offset'] >= 0 && $request['offset'] <= 10);
});

it('returns nothing without a second search when nothing matches', function () {
    fakeSmk([]);

    expect(new NationalGalleryOfDenmarkSource()->search('nothing', 20))->toBeEmpty();
    Http::assertSentCount(1);
});

it('throws when the search fails', function () {
    Http::preventStrayRequests();
    Http::fake([config('frame.smk.api_url').'/art/search/*' => Http::response('', 503)]);

    new NationalGalleryOfDenmarkSource()->search(null, 20);
})->throws(RequestException::class);

it('downloads the image bytes', function () {
    $url = 'https://iip.smk.dk/iiif/jp2/1.tif.jp2/full/!3000,3000/0/default.jpg';
    Http::preventStrayRequests();
    Http::fake([$url => Http::response('jpeg-bytes')]);

    expect(new NationalGalleryOfDenmarkSource()->image(new ArtworkData(1, 'Painting', null, null, $url)))->toBe('jpeg-bytes');
});
