<?php
require_once __DIR__ . '/Connection.php';

function addAnime($name, $day, $link, $image_url, $time)
{ 
    $pdo = connection();
    $stmt = $pdo->prepare("INSERT INTO anime (name, day, link, image_url, time) VALUES (:name, :day, :link, :image_url, :time)");
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':day', $day);
    $stmt->bindParam(':link', $link);
    $stmt->bindParam(':image_url', $image_url);
    $stmt->bindParam(':time', $time);
    $stmt->execute();
    return $pdo->lastInsertId(); // Return the ID of the newly inserted anime
}


function updateAnime($id, $name, $day, $link, $image_url, $time){
    $pdo = connection();
    $stmt = $pdo->prepare("UPDATE anime SET name = :name, day = :day, link = :link, image_url = :image_url, time = :time WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':day', $day);
    $stmt->bindParam(':link', $link);
    $stmt->bindParam(':image_url', $image_url);
    $stmt->bindParam(':time', $time);
    $stmt->execute();
    return $pdo->lastInsertId(); // Esta retornando 0, ent n funciona aqui
};

function addStreamingLink($animeId, $streamingId)
{
    $stmt = connection()->prepare("INSERT INTO stream_week_link (anime_id, streaming_id) VALUES (:animeId, :streamingId)");
    $stmt->bindParam(':animeId', $animeId);
    $stmt->bindParam(':streamingId', $streamingId);
    $stmt->execute();
}

function deleteStreamingLink($animeId) {
    $stmt = connection()->prepare("DELETE FROM stream_week_link WHERE anime_id = :animeId");
    $stmt->bindParam(':animeId', $animeId);
    $stmt->execute();
}

function getAnimeStreamingLinks($animeId)
{
    $stmt = connection()->prepare("SELECT s.name FROM stream_week_link as swl INNER JOIN streaming as s ON s.id = swl.streaming_id WHERE swl.anime_id = :animeId");
    $stmt->bindParam(':animeId', $animeId);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function getAnimeStreamingId($animeId)
{
    $stmt = connection()->prepare("SELECT swl.streaming_id FROM stream_week_link as swl WHERE swl.anime_id = :animeId");
    $stmt->bindParam(':animeId', $animeId);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function getAllAnimes()
{
    $stmt = connection()->prepare("SELECT * FROM anime ORDER BY name");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getImportedSeasonKey()
{
    $stmt = connection()->query(
        "SELECT season_year, season_name
         FROM anime
         WHERE season_year IS NOT NULL AND season_name IS NOT NULL
         LIMIT 1"
    );
    $season = $stmt->fetch(PDO::FETCH_ASSOC);

    return $season === false
        ? 'manual'
        : $season['season_year'] . '-' . $season['season_name'];
}

function deleteAllAnimes()
{
    $stmt = connection()->prepare("DELETE FROM anime");
    $stmt->execute();
}

function replaceAllAnimes(array $animes, $seasonYear, $seasonName)
{
    if ($animes === []) {
        throw new InvalidArgumentException('A lista de animes não pode estar vazia.');
    }

    $pdo = connection();
    $pdo->beginTransaction();

    try {
        $pdo->exec("DELETE FROM stream_week_link");
        $pdo->exec("DELETE FROM anime");

        $stmt = $pdo->prepare(
            "INSERT INTO anime (name, day, link, image_url, time, alternative_title, start_date, season_year, season_name)
             VALUES (:name, :day, :link, :image_url, :time, :alternative_title, :start_date, :season_year, :season_name)"
        );

        foreach ($animes as $anime) {
            $stmt->execute([
                ':name' => $anime['name'],
                ':day' => $anime['day'],
                ':link' => $anime['link'],
                ':image_url' => $anime['image_url'],
                ':time' => $anime['time'],
                ':alternative_title' => $anime['alternative_title'],
                ':start_date' => $anime['start_date'],
                ':season_year' => $seasonYear,
                ':season_name' => $seasonName,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}