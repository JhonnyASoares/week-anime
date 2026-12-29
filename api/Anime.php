<?php 
require_once __DIR__ . '/../model/Anime.php';
require_once __DIR__ . '/../model/MyAnimeList.php';

header('Content-Type: application/json; charset=utf-8');

if (isset($_GET['animes'])) {
    $animes = getAnimes();
    echo json_encode($animes);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'import_season') {
    importSeasonFromMyAnimeList();
    exit;
}

if (!isset($_POST['name'], $_POST['day'], $_POST['link'], $_POST['image_url']) ||
    $_POST['name'] === '' ||
    $_POST['day'] === '' ||
    $_POST['link'] === '' ||
    $_POST['image_url'] === '') {
    echo json_encode([
        "success" => false,
        "message" => "Erro! Dados faltantes.",
    ]);
    exit;
}
        
registerAnime();


function registerAnime()
{
    $message = 'adicionar';

    try {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $day = $_POST['day'];
        $link = $_POST['link'];
        $image_url = $_POST['image_url'];
        $time = $_POST['time'] === '' ? null : $_POST['time']; // Use null if time is not provided
        $streamingPlatforms = $_POST['streaming'] ?? []; // Use an empty array if no streaming platforms are selected
        
        if ($id && !empty($id)) {
            $animeId = $id;
            
            updateAnime($animeId, $name, $day, $link, $image_url, $time);
            
            deleteStreamingLink($animeId);
            $message = 'atualizar';
        } else {

            // Call the function to add the anime to the database
            $animeId = addAnime($name, $day, $link, $image_url, $time);
        }


        foreach ($streamingPlatforms as $platformId) {
            addStreamingLink($animeId, $platformId);
        }

        echo json_encode([
            "success" => true,
            "message" => "Sucesso ao ". $message ." anime!"
        ]);
    } catch (Exception $e) {

        echo json_encode([
            "success" => false,
            "message" => "Erro ao ". $message ." o anime: " . $e->getMessage()
        ]);
    }
}


function getAnimes()
{
    try {
        $animes = getAllAnimes();
        foreach ($animes as &$anime) {
            $anime['time'] = $anime['time'] ? substr($anime['time'], 0, 5) : ''; // Format time to HH:MM if available
            $anime['streaming'] = getAnimeStreamingId($anime['id']);
        }
        return $animes;
    } catch (Exception $e) {
        echo json_encode([
            "success" => false,
            "message" => "Erro ao buscar os animes: " . $e->getMessage()
        ]);
        exit;
    }
}

function importSeasonFromMyAnimeList()
{
    $yearValue = $_POST['year'] ?? null;
    $year = is_string($yearValue)
        ? filter_var($yearValue, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1917, 'max_range' => 2100],
        ])
        : false;
    $season = $_POST['season'] ?? null;

    if ($year === false || !is_string($season) || !in_array($season, ['summer', 'fall', 'winter', 'spring'], true)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Selecione um ano e uma temporada válidos.',
        ]);
        return;
    }

    try {
        $clientId = getMalClientId();
        $malAnimes = fetchMyAnimeListSeason($year, $season, $clientId);
        if ($malAnimes === []) {
            throw new RuntimeException('O MAL não retornou animes; a lista atual foi preservada.');
        }

        $animes = [];
        foreach ($malAnimes as $malAnime) {
            $anime = normalizeMyAnimeListAnime($malAnime);
            if ($anime !== null) {
                $animes[] = $anime;
            }
        }

        if ($animes === []) {
            throw new RuntimeException('Nenhum anime retornado pelo MAL tinha dados suficientes; a lista atual foi preservada.');
        }

        replaceAllAnimes($animes, $year, $season);
        $skipped = count($malAnimes) - count($animes);
        $message = count($animes) . ' animes importados.';
        if ($skipped > 0) {
            $message .= ' ' . $skipped . ' registros foram ignorados por não serem TV/ONA ou por falta de dados necessários.';
        }

        echo json_encode([
            'success' => true,
            'message' => $message,
            'imported' => count($animes),
            'skipped' => $skipped,
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        error_log('Falha ao importar temporada do MAL: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Não foi possível importar a temporada: ' . $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE);
    }
}