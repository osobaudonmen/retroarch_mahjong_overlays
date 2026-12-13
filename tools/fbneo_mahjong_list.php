<?php

namespace OsobaTool;

require_once(__DIR__ . '/../vendor/autoload.php');
require_once(__DIR__ . '/Classes/ReadmeFile.php');

use Menrui\Reader\MameDat;
use OsobaTool\Classes\ReadmeFile;

$fbSrc      = $argv[1];
$readmeFile = $argv[2] ?? null;
$lang       = $argv[3] ?? 'ja';

if (!is_dir($fbSrc)) {
    echo "$fbSrc not found.\n";
    exit(1);
}

$datFile = "$fbSrc/dats/FinalBurn Neo (ClrMame Pro XML, Arcade only).dat";
if (!file_exists($datFile)) {
    echo "$datFile not found.\n";
    exit(1);
}

if ($readmeFile && !file_exists($readmeFile)) {
    echo "$readmeFile not found.\n";
    exit(1);
}

$unplayables = [];
$clones      = [];
$candidates  = [];
$games       = MameDat::read($datFile);
foreach ($games as $game) {
    if (MameDat::isOriginal($game)) {
        if (MameDat::isPlayable($game)) {
            $candidates[] = $game;
        } else {
            $unplayables[] = $game;
        }
    } else {
        $clones[] = $game;
    }
}

foreach ($unplayables as $unplayable) {
    foreach ($clones as $clone) {
        if ((string)$unplayable['name'] === (string)$clone['cloneof'] && MameDat::isPlayable($clone)) {
            $candidates[] = $clone;
            break;
        }
    }
}

$srcCache = [];
$outputs = [];
foreach ($candidates as $candidate) {
    $name = (string)$candidate['name'];
    $srcf = (string)$candidate['sourcefile'];

    $srcp = $fbSrc . '/src/burn/drv/' . $srcf;
    if (!file_exists($srcp)) {
        echo "$srcp not found\n";
        exit(1);
    }
    $src = $srcCache[$srcp] ??= file_get_contents($srcp);

    $quotedName = preg_quote($name, '/');
    if (preg_match('/struct\s+BurnDriver\s+\S+\s*=\s*\{\s*"' . $quotedName . '"[^;]*?\};/s', $src, $m)) {
        if (str_contains($m[0], 'GBF_MAHJONG')) {
            $outputs[$name] = $candidate;
        }
    }
}

ksort($outputs);
ReadmeFile::sortGames($outputs);

if ($readmeFile) {
    $header = $lang === 'en'
        ? '|Manufacturer|Year|ROM Set|Game Title|Status|Notes|'
        : '|メーカー|年|ROMセット|タイトル|状態|備考|';
    $table = [
        $header,
        '|---|---|---|---|---|---|',
    ];
    foreach ($outputs as $game) {
        $name = (string)$game['name'];
        $desc = (string)$game->description;
        $manu = (string)$game->manufacturer;
        $year = (string)$game->year;
        $data = ['', $name, $desc, $manu, $year, '', '', ''];
        if (!MameDat::isOriginal($game)) {
            $note = $lang === 'en'
                ? sprintf('Alternative for non-working %s', $game['cloneof'])
                : sprintf('動作しない %s の代替', $game['cloneof']);
            if (!str_contains($data[6], $note)) {
                $data[6] = $note . $data[6];
            }
        }
        $data = ReadmeFile::fix($data, $lang, 'fbneo');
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
    ReadmeFile::writeTable($readmeFile, 'fbneo_games', $table);
    echo "updated $readmeFile.\n";
} else {
    foreach ($outputs as $name => $game) {
        $desc = (string)$game->description;
        echo "$name, $desc\n";
    }
}
