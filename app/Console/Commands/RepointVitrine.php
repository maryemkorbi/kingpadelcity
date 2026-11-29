<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * The whole integration with the club's public site (Table 4.5): the
 * destination of its booking links, and nothing else.
 *
 *   php artisan vitrine:repoint            writes config('kpc.booking_url')
 *   php artisan vitrine:repoint URL        writes URL instead
 *   php artisan vitrine:repoint --check    changes nothing, reports and fails
 *                                          if a link does not lead to the grid
 *
 * A booking link is an href that leads either to the rented system or to a
 * platform's availability grid (an address ending in /disponibilites). Only
 * the value of that href is rewritten: the pages keep their content, their
 * styling and every other link.
 */
class RepointVitrine extends Command
{
    protected $signature = 'vitrine:repoint
                            {url? : Destination of the links (default: config kpc.booking_url)}
                            {--path= : Folder of the site (default: site-vitrine)}
                            {--check : Report only, without changing any file}';

    protected $description = 'Point every booking link of the club site at the platform\'s availability grid';

    public function handle(): int
    {
        $target = rtrim($this->argument('url') ?: config('kpc.booking_url'), '/');
        $path   = $this->option('path') ?: config('kpc.vitrine_path');

        if (! filter_var($target, FILTER_VALIDATE_URL)) {
            $this->error("Adresse invalide : {$target}");

            return self::FAILURE;
        }

        $pages = glob(rtrim($path, '/\\').DIRECTORY_SEPARATOR.'*.html') ?: [];

        if ($pages === []) {
            $this->error("Aucune page HTML dans {$path}");

            return self::FAILURE;
        }

        $host    = preg_quote(config('kpc.previous_booking_host'), '#');
        $pattern = '#href=(["\'])(https?://'.$host.'[^"\']*|https?://[^"\']*/disponibilites/?)\1#i';

        $rows = [];
        $links = $toChange = $stillOld = 0;

        foreach ($pages as $page) {
            $html = file_get_contents($page);

            preg_match_all($pattern, $html, $found);

            $count   = count($found[2]);
            $differs = count(array_filter($found[2], fn ($href) => rtrim($href, '/') !== $target));
            $old     = count(array_filter($found[2], fn ($href) => stripos($href, config('kpc.previous_booking_host')) !== false));

            $links    += $count;
            $toChange += $differs;
            $stillOld += $old;

            if ($count > 0 && ! $this->option('check') && $differs > 0) {
                $html = preg_replace($pattern, 'href=$1'.$target.'$1', $html);
                file_put_contents($page, $html);
            }

            $rows[] = [basename($page), $count, $differs];
        }

        $this->table(['Page', 'Liens de réservation', $this->option('check') ? 'À corriger' : 'Réécrits'], $rows);
        $this->line(count($pages).' pages, '.$links.' liens de réservation, destination : '.$target);

        if ($this->option('check')) {
            if ($toChange > 0) {
                $this->warn("{$toChange} lien(s) ne mènent pas à cette adresse, dont {$stillOld} vers l'ancien système.");

                return self::FAILURE;
            }

            $this->info('Tous les liens mènent à la grille des disponibilités.');

            return self::SUCCESS;
        }

        $this->info($toChange.' lien(s) réécrit(s). Le contenu des pages est inchangé.');

        return self::SUCCESS;
    }
}
