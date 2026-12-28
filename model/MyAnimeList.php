<?php

function fetchMyAnimeListSeason($year, $season, $clientId)
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('A extensão cURL do PHP não está habilitada.');
    }

    $fields = 'id,title,main_picture,alternative_titles,broadcast,start_date,start_season,media_type';
    $url = 'https://api.myanimelist.net/v2/anime/season/'
        . rawurlencode((string) $year) . '/'
        . rawurlencode($season) . '?'
        . http_build_query(['limit' => 100, 'fields' => $fields]);
    $animes = [];
    $visitedUrls = [];

    while ($url !== null) {
        if (isset($visitedUrls[$url])) {
            throw new RuntimeException('O MAL retornou uma paginação repetida.');
        }
        $visitedUrls[$url] = true;

        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Não foi possível iniciar a requisição ao MAL.');
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HTTPHEADER => [
                'X-MAL-CLIENT-ID: ' . $clientId,
                'Accept: application/json',
            ],
        ]);

        $response = curl_exec($curl);
        $curlError = curl_error($curl);
        $statusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException('Falha na comunicação com o MAL: ' . $curlError);
        }
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException("O MAL respondeu com o status HTTP {$statusCode}.");
        }

        try {
            $payload = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('O MAL retornou uma resposta JSON inválida.', 0, $e);
        }

        if (!is_array($payload) || !isset($payload['data']) || !is_array($payload['data'])) {
            throw new RuntimeException('A resposta do MAL não contém a lista de animes esperada.');
        }

        foreach ($payload['data'] as $entry) {
            if (isset($entry['node']) && is_array($entry['node'])) {
                $animes[] = $entry['node'];
            }
        }

        $nextUrl = $payload['paging']['next'] ?? null;
        if ($nextUrl === null) {
            $url = null;
            continue;
        }
        if (!is_string($nextUrl)) {
            throw new RuntimeException('A URL de paginação do MAL é inválida.');
        }

        $url = myAnimeListNextUrl($nextUrl, $fields);
    }

    return $animes;
}

function myAnimeListNextUrl($url, $fields)
{
    $parts = parse_url($url);
    if (
        $parts === false
        || ($parts['scheme'] ?? '') !== 'https'
        || ($parts['host'] ?? '') !== 'api.myanimelist.net'
        || !isset($parts['path'])
    ) {
        throw new RuntimeException('O MAL retornou uma URL de paginação inválida.');
    }

    $query = [];
    parse_str($parts['query'] ?? '', $query);
    $query['fields'] = $fields;

    return 'https://api.myanimelist.net' . $parts['path'] . '?' . http_build_query($query);
}

function normalizeMyAnimeListAnime(array $anime)
{
    $mediaType = $anime['media_type'] ?? null;
    if (!in_array($mediaType, ['tv', 'ona'], true)) {
        return null;
    }

    $id = filter_var($anime['id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $name = $anime['title'] ?? null;
    $picture = $anime['main_picture'] ?? [];
    $imageUrl = is_array($picture) ? ($picture['large'] ?? $picture['medium'] ?? null) : null;
    if ($id === false || !is_string($name) || trim($name) === '' || !is_string($imageUrl) || $imageUrl === '') {
        return null;
    }

    $startDate = validMyAnimeListDate($anime['start_date'] ?? null);
    $dayNames = [
        'sunday' => 'domingo',
        'monday' => 'segunda',
        'tuesday' => 'terça',
        'wednesday' => 'quarta',
        'thursday' => 'quinta',
        'friday' => 'sexta',
        'saturday' => 'sábado',
    ];
    $broadcast = $anime['broadcast'] ?? [];
    $broadcastDay = is_array($broadcast) ? ($broadcast['day_of_the_week'] ?? null) : null;
    $day = is_string($broadcastDay) ? ($dayNames[strtolower($broadcastDay)] ?? null) : null;
    if ($day === null && $startDate !== null) {
        $day = zellerPortugueseWeekday($startDate);
    }
    if ($day === null) {
        return null;
    }

    $broadcastTime = is_array($broadcast) ? ($broadcast['start_time'] ?? null) : null;
    $time = is_string($broadcastTime)
        && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $broadcastTime)
        ? $broadcastTime
        : null;
    $alternativeTitles = $anime['alternative_titles'] ?? [];
    $alternativeTitle = is_array($alternativeTitles)
        && isset($alternativeTitles['en'])
        && is_string($alternativeTitles['en'])
        ? $alternativeTitles['en']
        : null;

    return [
        'name' => trim($name),
        'day' => $day,
        'link' => (string) $id,
        'image_url' => $imageUrl,
        'time' => $time,
        'alternative_title' => $alternativeTitle,
        'start_date' => $startDate,
    ];
}

function validMyAnimeListDate($date)
{
    if (!is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
        return null;
    }

    return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]) ? $date : null;
}

function zellerPortugueseWeekday($date)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
        return null;
    }

    $year = (int) $matches[1];
    $month = (int) $matches[2];
    $day = (int) $matches[3];
    if (!checkdate($month, $day, $year)) {
        return null;
    }

    if ($month < 3) {
        $month += 12;
        $year--;
    }

    $century = intdiv($year, 100);
    $yearOfCentury = $year % 100;
    $weekday = (
        $day
        + intdiv(13 * ($month + 1), 5)
        + $yearOfCentury
        + intdiv($yearOfCentury, 4)
        + intdiv($century, 4)
        + 5 * $century
    ) % 7;

    return ['sábado', 'domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta'][$weekday];
}
