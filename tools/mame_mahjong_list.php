<?php

namespace OsobaTool;

require_once(__DIR__ . '/../vendor/autoload.php');
require_once(__DIR__ . '/Classes/ReadmeFile.php');

use Menrui\Reader\MameDat;
use OsobaTool\Classes\ReadmeFile;

$datFile    = $argv[1];
$readmeFile = $argv[2] ?? null;
$lang       = $argv[3] ?? 'ja';

if (!file_exists($datFile)) {
    echo "$datFile not found.\n";
    exit(1);
}

if ($readmeFile && !file_exists($readmeFile)) {
    echo "$readmeFile not found.\n";
    exit(1);
}

$isMahjongGame = static function (\SimpleXMLElement $game): bool {
    foreach ($game->input as $input) {
        foreach ($input->control as $ctrl) {
            if ((string)$ctrl['type'] === 'mahjong') {
                $buttons = (int)$ctrl['buttons'];
                if (19 <= $buttons && $buttons !== 30) {
                    return true;
                }
            }
        }
    }
    return false;
};

$games = [];
$unplayables = [];
$clones = [];
foreach (MameDat::read($datFile) as $game) {
    if (!$isMahjongGame($game)) {
        continue;
    }
    if (MameDat::isOriginal($game)) {
        if (MameDat::isPlayable($game)) {
            $games[] = $game;
        } else {
            $unplayables[(string)$game['name']] = true;
        }
    } elseif (MameDat::isPlayable($game)) {
        $clones[] = $game;
    }
}

foreach (array_keys($unplayables) as $unplayableName) {
    foreach ($clones as $clone) {
        if ($unplayableName === (string)$clone['cloneof']) {
            $games[] = $clone;
            break;
        }
    }
}

ReadmeFile::sortGames($games);

if ($readmeFile) {
    $header = $lang === 'en'
        ? '|Manufacturer|Year|ROM Set|Game Title|Status|Notes|'
        : '|メーカー|年|ROMセット|タイトル|状態|備考|';
    $table = [
        $header,
        '|---|---|---|---|---|---|',
    ];
    foreach ($games as $game) {
        $name = (string)$game['name'];
        $desc = (string)$game->description;
        $manu = (string)$game->manufacturer;
        $year = (string)$game->year;
        $note = '';
        if (!MameDat::isOriginal($game)) {
            $note = $lang === 'en'
                ? sprintf('Alternative for non-working %s', $game['cloneof'])
                : sprintf('動作しない %s の代替', $game['cloneof']);
        }
        $data = ['', $name, $desc, $manu, $year, '', $note, ''];
        $data = ReadmeFile::fix($data, $lang, 'mame');
        $table[] = implode('|', [
            '',
            $manu,
            $year,
            $name,
            $desc,
            $data[5] ?? '',
            $data[6] ?? '',
            '',
        ]);
    }
    ReadmeFile::writeTable($readmeFile, 'mame_games', $table);
    echo "updated $readmeFile.\n";
} else {
    foreach ($games as $game) {
        $name = (string)$game['name'];
        $desc = (string)$game->description;
        echo "$name, $desc\n";
    }
}
