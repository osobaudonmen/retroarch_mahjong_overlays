# Mahjong Senpu (Japan) (`mjsenpu`)

このゲームは通常の麻雀操作（`A`〜`N`、チー/ポン/カン/リーチ/アガリ、`BET`）を行えますが、一部の特殊ボタンがオーバーレイに未対応のため **制約あり（`⚠️`）** としています。

## 制約内容

- **`Last Chance` ボタン未対応**: 本リポジトリのオーバーレイ（`mahjong_mjsenpu.cfg`）には `Last Chance`（デフォルトキー: `Right Alt`）のボタンが配置されていません。
- 通常の対局プレイ自体はオーバーレイのみで進行可能ですが、`Last Chance` を使用したい場合は物理キーボードまたは標準キーボードオーバーレイ（`US-101` 等）から `Right Alt` を入力する必要があります。
- **`Double Up` 系ボタン（デフォルト `Off`）**: `Double Up`（`Right Shift`）、`Take Score`（`Right Ctrl`）、`Big`（`Enter`）、`Small`（`BackSpace`）は DIP スイッチで有効にできますが、デフォルトでは `Off` のためオーバーレイ未対応です。
