<?php

use Coleus\Frame\Data\ArtworkData;
use Coleus\Frame\Sources\RijksmuseumSource;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Fakes a search whose results span `$pages` pages; every page lists the same
 * `$ids`, and page n links to page n + 1 through `pageToken`.
 *
 * @param  list<int>  $ids
 * @param  array<int, ?array<string, mixed>>  $records  null answers 404
 */
function fakeRijks(array $ids, array $records, int $pages = 1): void
{
    Http::preventStrayRequests();

    Http::fake([
        config('frame.rijks.search_url').'*' => function (Request $request) use ($ids, $pages) {
            $page = (int) ($request['pageToken'] ?? 1);

            return Http::response([
                'partOf' => ['totalItems' => $pages * RijksmuseumSource::PageSize],
                'orderedItems' => array_map(fn (int $id) => ['id' => "https://id.rijksmuseum.nl/{$id}"], $ids),
                ...($page < $pages ? ['next' => ['id' => config('frame.rijks.search_url').'?pageToken='.($page + 1)]] : []),
            ]);
        },
        'https://id.rijksmuseum.nl/*' => function (Request $request) use ($records) {
            $id = (int) basename(parse_url($request->url(), PHP_URL_PATH));

            return ($records[$id] ?? null) ? Http::response($records[$id]) : Http::response('', 404);
        },
    ]);
}

function rijksRecord(int $id, array $overrides = []): array
{
    return [
        '@id' => "https://id.rijksmuseum.nl/{$id}",
        'title' => "Painting {$id}",
        'creator' => ['@id' => 'https://id.rijksmuseum.nl/1', 'title' => "Artist {$id}"],
        'date' => '1899',
        'relation' => ['@id' => "https://iiif.micr.io/{$id}/full/max/0/default.jpg"],
        'rights' => ['@id' => RijksmuseumSource::PublicDomainRights[0]],
        ...$overrides,
    ];
}

it('returns public domain paintings with a bounded IIIF image', function () {
    fakeRijks([1, 2, 3, 4, 5], [
        1 => rijksRecord(1),
        2 => rijksRecord(2, ['rights' => ['@id' => 'http://rightsstatements.org/vocab/InC/1.0/']]),
        3 => rijksRecord(3, ['relation' => null]),
        4 => null,
        5 => rijksRecord(5, [
            'title' => [['@language' => 'nl', '@value' => 'Molen'], ['@language' => 'en', '@value' => 'Mill']],
            'creator' => [['title' => 'First Artist'], ['title' => 'Second Artist']],
            'date' => null,
        ]),
    ]);

    $artworks = new RijksmuseumSource()->search(null, 5)->sortBy('source_id')->values();

    expect($artworks->all())->toEqual([
        new ArtworkData(1, 'Painting 1', 'Artist 1', '1899', 'https://iiif.micr.io/1/full/!3000,3000/0/default.jpg'),
        new ArtworkData(5, 'Mill', 'First Artist', null, 'https://iiif.micr.io/5/full/!3000,3000/0/default.jpg'),
    ]);
});

it('searches paintings with an image and matches the query against descriptions', function (?string $query) {
    fakeRijks([1], [1 => rijksRecord(1)]);

    new RijksmuseumSource()->search($query, 5);

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), config('frame.rijks.search_url'))
        && $request['type'] === 'painting'
        && $request['imageAvailable'] === 'true'
        && ($request->data()['description'] ?? null) === $query);
})->with([
    'with a query' => 'windmill',
    'without a query' => null,
]);

it('asks for the Dublin Core record of each result', function () {
    fakeRijks([1], [1 => rijksRecord(1)]);

    new RijksmuseumSource()->search(null, 5);

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://id.rijksmuseum.nl/1')
        && $request['_profile'] === 'dc'
        && $request->hasHeader('Accept', 'application/ld+json'));
});

it('takes at most the requested count from the page', function () {
    fakeRijks(range(1, 10), array_combine(range(1, 10), array_map(fn (int $id) => rijksRecord($id), range(1, 10))));

    expect(new RijksmuseumSource()->search(null, 3))->toHaveCount(3);
});

it('follows the cursor no further than the last page', function () {
    fakeRijks([1], [1 => rijksRecord(1)], pages: 3);

    new RijksmuseumSource()->search(null, 1);

    $searches = Http::recorded(fn (Request $request) => str_starts_with($request->url(), config('frame.rijks.search_url')));
    expect($searches->count())->toBeBetween(1, 3);
})->repeat(5);

it('returns nothing when nothing matches', function () {
    fakeRijks([], []);

    expect(new RijksmuseumSource()->search('nothing', 20))->toBeEmpty();
    Http::assertSentCount(1);
});

it('throws when the search fails', function () {
    Http::preventStrayRequests();
    Http::fake([config('frame.rijks.search_url').'*' => Http::response('', 503)]);

    new RijksmuseumSource()->search(null, 20);
})->throws(RequestException::class);

it('downloads the image bytes', function () {
    $url = 'https://iiif.micr.io/1/full/!3000,3000/0/default.jpg';
    Http::preventStrayRequests();
    Http::fake([$url => Http::response('jpeg-bytes')]);

    expect(new RijksmuseumSource()->image(new ArtworkData(1, 'Painting', null, null, $url)))->toBe('jpeg-bytes');
});
