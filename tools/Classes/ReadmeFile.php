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

    public static function fix(array $data, string $lang = 'ja', string $target = 'mame'): array
    {
        for ($i = 0; $i < 8; $i++) {
            $data[$i] = $data[$i] ?? '';
        }

        $metaAll = self::loadMeta();
        $name    = trim($data[1]);
        $meta    = $metaAll[$name] ?? null;
        $cfgPath = sprintf('overlays/mahjong/mahjong_%s.cfg', $name);
        $hasCfg  = file_exists($cfgPath);

        // 既存Notesから旧リンク表記を除去して素のメモを抽出
        $note = trim($data[6]);
        $note = preg_replace('/\s*\/?\s*\[(詳細|Details)\]\(docs\/games\/[^)]+\)/', '', $note);
        $note = trim($note);

        if ($meta !== null) {
            if (isset($meta[$target]) && is_array($meta[$target])) {
                $meta = array_merge($meta, $meta[$target]);
            }
            $status = $meta['status'] ?? ($hasCfg ? 'complete' : 'uncreated');
            $data[5] = match ($status) {
                'complete'   => '✅',
                'setup'      => '⚙️',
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

        // 個別詳細ページが存在する場合は自動リンクを付与
        $linkDetails = $meta['details'] ?? true;
        $detailPath = $lang === 'en'
            ? sprintf('docs/games/%s.en.md', $name)
            : sprintf('docs/games/%s.md', $name);
        if ($linkDetails && file_exists($detailPath)) {
            $label = $lang === 'en' ? 'Details' : '詳細';
            $link  = "[$label]($detailPath)";
            $note  = $note !== '' ? "$note / $link" : $link;
        }

        $data[6] = $note;
        return $data;
    }
}
