<?php

namespace OsobaTool\Classes;

class ReadmeFile
{
    private const META_PATH = __DIR__ . '/../../templates/mahjong/game_meta.json';
    private static ?array $metaCache = null;

    public static function loadMeta(): array
    {
        if (self::$metaCache !== null) {
            return self::$metaCache;
        }
        if (!file_exists(self::META_PATH)) {
            return self::$metaCache = [];
        }
        $json = json_decode(file_get_contents(self::META_PATH), true);
        return self::$metaCache = is_array($json) ? $json : [];
    }

    public static function readTable(string $readmeFile, string $tableName): array
    {
        $readmeGames = [];
        $inList = false;
        $inBody = false;
        $romCol = 1;
        foreach (file($readmeFile) as $line) {
            $line = trim($line);
            if ("<!-- $tableName -->" === $line) {
                $inList = true;
            } elseif ("<!-- /$tableName -->" === $line) {
                break;
            } elseif ($inList && !$inBody && str_starts_with($line, '|')) {
                $cols = explode('|', $line);
                if (isset($cols[3]) && stripos($cols[3], 'ROM') !== false) {
                    $romCol = 3;
                }
            } elseif ($inList && str_starts_with($line, '|-')) {
                $inBody = true;
            } elseif ($inBody && $line) {
                $data = explode('|', $line);
                if ($romCol === 3) {
                    $data = [
                        '',
                        trim($data[3] ?? ''),
                        trim($data[4] ?? ''),
                        trim($data[1] ?? ''),
                        trim($data[2] ?? ''),
                        trim($data[5] ?? ''),
                        trim($data[6] ?? ''),
                        '',
                    ];
                }
                $name = trim($data[1] ?? '');
                $name && ($readmeGames[$name] = $data);
            }
        }
        return $readmeGames;
    }

    public static function writeTable(string $readmeFile, string $tableName, array $table): void
    {
        $table = [
            "<!-- $tableName -->",
            '',
            ...$table,
            '',
            "<!-- /$tableName -->",
        ];
        $text = file_get_contents($readmeFile);
        $tName = preg_quote($tableName, '#');
        $text = preg_replace(
            "#<!-- $tName -->.*?<!-- /$tName -->#s",
            implode("\n", $table),
            $text
        );
        file_put_contents($readmeFile, $text);
    }

    public static function sortGames(array &$games): void
    {
        usort($games, function ($a, $b) {
            $r = strcmp((string)$a->manufacturer, (string)$b->manufacturer);
            if ($r === 0) {
                $r = (int)$a->year - (int)$b->year;
            }
            if ($r === 0) {
                $r = strcmp((string)$a['name'], (string)$b['name']);
            }
            return $r;
        });
    }

    public static function fix(array $data, string $lang = 'ja'): array
    {
        for ($i = 0; $i < 8; $i++) {
            $data[$i] = $data[$i] ?? '';
        }

        $metaAll = self::loadMeta();
        $name    = trim($data[1]);
        $meta    = $metaAll[$name] ?? null;
        $cfgPath = sprintf('overlays/mahjong/mahjong_%s.cfg', $name);
        $hasCfg  = file_exists($cfgPath);

        $extra = [];
        if ($hasCfg) {
            $cfgText = file_get_contents($cfgPath);
            if (str_contains($cfgText, 'bet.png')) {
                $extra[] = '[BET]';
            }
            if (str_contains($cfgText, 'ff.png')) {
                $extra[] = '[F/F]';
            }
        }

        // 既存Notesから旧リンク表記を除去して素のメモを抽出
        $note = trim($data[6]);
        $note = preg_replace('/\s*\/?\s*\[(詳細|Details)\]\(docs\/games\/[^)]+\)/', '', $note);
        $note = trim($note);

        if ($meta !== null) {
            $status = $meta['status'] ?? ($hasCfg ? 'complete' : 'uncreated');
            $data[5] = match ($status) {
                'complete'   => '✅',
                'limited'    => '⚠️',
                'unplayable' => '❌',
                'excluded'   => '➖',
                default      => '',
            };
            $metaNoteKey = $lang === 'en' ? 'note_en' : 'note_ja';
            if (!empty($meta[$metaNoteKey])) {
                $note = $meta[$metaNoteKey];
            }
        } elseif ($hasCfg) {
            $data[5] = '✅';
        } elseif (stripos($note, 'Not a mahjong game') !== false || stripos($note, 'Gamepad mode available') !== false) {
            $data[5] = '➖';
        } else {
            $data[5] = '';
        }

        foreach ($extra as $e) {
            if (!str_contains($note, $e)) {
                $note = $note !== '' ? "$e $note" : $e;
            }
        }

        // 個別詳細ページが存在する場合は自動リンクを付与
        $detailPath = $lang === 'en'
            ? sprintf('docs/games/%s.en.md', $name)
            : sprintf('docs/games/%s.md', $name);
        if (file_exists($detailPath)) {
            $label = $lang === 'en' ? 'Details' : '詳細';
            $link  = "[$label]($detailPath)";
            $note  = $note !== '' ? "$note / $link" : $link;
        }

        $data[6] = $note;
        return $data;
    }
}
