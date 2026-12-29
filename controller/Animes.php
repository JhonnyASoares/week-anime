<?php
require_once '../model/Anime.php';

//print_r('<pre>');
//print_r(weekData());

function weekData()
{
    $animes = getAllAnimes();
    $weekData = [
        'domingo' => [],
        'segunda' => [],
        'terça' => [],
        'quarta' => [],
        'quinta' => [],
        'sexta' => [],
        'sábado' => []
    ];

    foreach ($animes as $anime) {
        $day = $anime['day'];
        if (isset($weekData[$day])) {
            $link = (string) $anime['link'];
            if (preg_match('/^\d+$/', $link)) {
                $link = 'https://myanimelist.net/anime/' . $link;
            }

            $weekData[$day][] = [
                'visibility_id' => preg_match('/^\d+$/', (string) $anime['link'])
                    ? 'mal-' . $anime['link']
                    : 'anime-' . $anime['id'],
                'name' => $anime['name'],
                'image' => $anime['image_url'],
                'link' => $link,
                'time' => $anime['time'] ? substr($anime['time'], 0, 5) : '', // Format time to HH:MM if available
                'streaming' => getAnimeStreamingLinks($anime['id']) // You can add streaming platforms here if needed
            ];
        }
    }

    return $weekData;
}