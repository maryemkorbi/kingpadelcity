<?php

/*
|--------------------------------------------------------------------------
| Integration with the club's public site (Table 4.5)
|--------------------------------------------------------------------------
| 14 pages, 39 links repointed, new destination: the platform's availability
| grid, changes to page content: none.
*/

use Illuminate\Support\Facades\File;

/** A copy of the 14 pages only: the site's photographs are not needed here. */
function vitrineCopy(string $name): string
{
    $copy = storage_path('framework/testing/'.$name);
    File::deleteDirectory($copy);
    File::ensureDirectoryExists($copy);

    foreach (glob(base_path('site-vitrine').'/*.html') as $page) {
        File::copy($page, $copy.'/'.basename($page));
    }

    return $copy;
}

function bookingLinks(string $folder): array
{
    $links = [];

    foreach (glob($folder.'/*.html') as $page) {
        preg_match_all('#href=["\']([^"\']*(?:/disponibilites/?|padel\.kingpadelcity\.com[^"\']*))["\']#i', file_get_contents($page), $m);
        $links[basename($page)] = $m[1];
    }

    return $links;
}

it('sends all 39 booking links of the 14 pages to the availability grid', function () {
    $links = bookingLinks(base_path('site-vitrine'));
    $all   = array_merge(...array_values($links));

    expect($links)->toHaveCount(14)
        ->and($all)->toHaveCount(39)
        ->and(array_filter($all, fn ($href) => str_contains($href, 'padel.kingpadelcity.com')))->toBeEmpty()
        ->and(array_filter($all, fn ($href) => ! str_ends_with(rtrim($href, '/'), '/disponibilites')))->toBeEmpty();
});

it('repoints the links to a new address and changes nothing else in the pages', function () {
    $copy = vitrineCopy('vitrine');

    // Put one page back the way the club's site was: the rented system.
    $index = $copy.'/index.html';
    $original = file_get_contents($index);
    file_put_contents($index, preg_replace('#href="[^"]*/disponibilites"#', 'href="https://padel.kingpadelcity.com/"', $original, 1));

    $this->artisan('vitrine:repoint', ['url' => 'https://reservation.example.tn/disponibilites', '--path' => $copy])
        ->assertSuccessful();

    $all = array_merge(...array_values(bookingLinks($copy)));

    expect($all)->toHaveCount(39)
        ->and(array_unique($all))->toBe(['https://reservation.example.tn/disponibilites']);

    // Only the destinations changed.
    foreach (glob(base_path('site-vitrine').'/*.html') as $page) {
        $before = preg_replace('#href="[^"]*/disponibilites"#', 'href="X"', file_get_contents($page));
        $after  = preg_replace('#href="[^"]*/disponibilites"#', 'href="X"', file_get_contents($copy.'/'.basename($page)));

        expect($after)->toBe($before);
    }

    $this->artisan('vitrine:repoint', ['url' => 'https://reservation.example.tn/disponibilites', '--path' => $copy, '--check' => true])
        ->assertSuccessful();

    File::deleteDirectory($copy);
});

it('fails the check when a link still leads to the rented system', function () {
    $copy = vitrineCopy('vitrine-old');

    $index = $copy.'/index.html';
    file_put_contents($index, preg_replace('#href="[^"]*/disponibilites"#', 'href="https://padel.kingpadelcity.com/"', file_get_contents($index), 1));

    $this->artisan('vitrine:repoint', ['--path' => $copy, '--check' => true])->assertFailed();

    File::deleteDirectory($copy);
});
