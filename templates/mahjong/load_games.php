<?php

/**
 * Load game layout definitions from games.json and normalize each entry
 * into the internal 7-element tuple (+ extra button flags) used by create.php and check.php.
 */
function loadMahjongGames(string $jsonPath): array
{
    $raw = json_decode(file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
    $games = [];
    foreach ($raw as $name => $g) {
        if (isset($g['ax'])) {
            $ax = (float)$g['ax'];
            $ay = (float)$g['ay'];
            $w  = (float)$g['w'];
            $h  = (float)$g['h'];
            $nx = (float)$g['nx'];
            $entry = [
                $ax + $w / 2,
                $w,
                $ay + $h / 2,
                0,
                $w / 2,
                $h / 2,
                $nx + $w / 2,
            ];
        } else {
            $hh = (float)$g['hh'];
            $nx = (float)$g['nx'];
            $entry = [
                (float)$g['ox'],
                (float)$g['dx'],
                (float)$g['oy'],
                (float)$g['dy'],
                (float)$g['hw'],
                $hh === 0.0 ? 0 : $hh,
                $nx === 0.0 ? 0 : $nx,
            ];
        }
        foreach (($g['buttons'] ?? []) as $btn) {
            $entry[] = $btn;
        }
        $games[$name] = $entry;
    }
    return $games;
}
