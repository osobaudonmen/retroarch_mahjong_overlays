---
name: overlay-manager
description: 麻雀オーバーレイ作成・検証・既存ゲームチェック・UI起動・一覧更新をメニューから呼び出す管理スキル。「オーバーレイ管理を開いて」で操作メニューを表示する。
---

# オーバーレイ管理スキル（メニュー・既存ゲームチェック）

麻雀オーバーレイの生成・検証・既存ゲーム分類・ドキュメント更新を一元的に呼び出すためのスキルです。

関連ファイル:
- 座標定義: [templates/mahjong/games.json](../../../templates/mahjong/games.json)
- メタデータ（状態・制約）: [templates/mahjong/game_meta.json](../../../templates/mahjong/game_meta.json)
- 個別詳細ページ: `docs/games/<rom>.md`（日本語）, `docs/games/<rom>.en.md`（英語）
- 一覧ファイル: `mj_mame.md`, `mj_mame.en.md`, `mj_fbneo.md`, `mj_fbneo.en.md`

---

## トリガー: 「オーバーレイ管理を開いて」

ユーザーが「オーバーレイ管理を開いて」等と指示した場合は、`ask_question` ツールを使用して以下の操作メニューを提示してください：

1. **新規ゲームのオーバーレイ作成** — 未対応ゲームを選んで採寸・生成・詳細判定を行う（`overlay-generator` スキルへ）
2. **オーバーレイの実画面検証** — 生成済みオーバーレイを RetroArch 実画面でテストする（`overlay-verify` スキルへ）
3. **既存ゲームのチェック・詳細ページ整備** — 既存ゲームを調査し、対象外／2画面手順／キー分類を判定して詳細ページ・メタデータを整備する（下記手順へ）
4. **採寸・生成 UI を開く** — `tools/overlay_generator.html` をローカル配信してブラウザで開く
5. **対応リスト（日英）の一括更新** — `make readme` を実行し、日英一覧と詳細リンクを再生成する

---

## 既存ゲームのチェック・詳細ページ整備手順

対象範囲（例: 未チェックの全対応済みゲーム、`Notes` 付きゲーム、特定 ROM など）を確認したうえで、以下の基準でチェック・整備を行います：

### 1. 判定基準

1. **対象外判定（`status: "excluded"` / `➖`）**
   - ゲームパッド（ジョイスティック）操作に対応しているゲーム（例: NeoGeo の一部やパッド対応作）、または麻雀以外のゲームはオーバーレイ不要のため `excluded` とする。
2. **対戦画面（2画面モード）判定（`dual_screen: true`）**
   - 起動時に 2画面分割表示になるゲームは、1人用（1画面）表示へ切り替える手順（MAME の Tab メニュー / Video Options / Dip Switches、FBNeo のコアオプション等）を確認する。
   - 1画面設定が必要な場合は `status: "limited"`（`⚠️`）とし、MAME / FBNeo それぞれの手順を個別詳細ページに記載する。
3. **特殊キー過不足の 3 分類判定**
   - 標準キー（`A`〜`N`, `チー`/`ポン`/`カン`/`リーチ`/`アガリ`, `COIN`, `START`）および既存の特殊ボタン（`BET`, `F/F`）で判定する：
     - **完全対応（`status: "complete"` / `✅`）**: 現状のキーのみで完全にプレイ可能（2画面切替も不要）。
     - **一部制約あり・要設定（`status: "limited"` / `⚠️`）**: 一部の操作（例: `Last Chance`, `Double Up`, `Take Score` 等）が使えない、または1画面設定が必要だが、ゲームとして遊べる。
     - **プレイ不可（`status: "unplayable"` / `❌`）**: 必須キーが未対応、またはエミュレータの入力不具合・フリーズ等により現状遊べない。

### 2. メタデータと詳細ページの出力

- [templates/mahjong/game_meta.json](../../../templates/mahjong/game_meta.json) に該当 ROM のエントリを追記・更新する：
  ```json
  "<rom>": {
    "status": "complete | limited | unplayable | excluded",
    "dual_screen": false,
    "gamepad": false,
    "missing_keys": [],
    "note_ja": "一覧Notes用の短い日本語要約",
    "note_en": "Short English summary for list Notes"
  }
  ```
- 1画面設定手順・不足キー・制約・プレイ不可理由のいずれかがある場合は、以下の日英両方の個別詳細ページを作成する：
  - 日本語: `docs/games/<rom>.md`
  - 英語: `docs/games/<rom>.en.md`
- 記載テンプレート（例）:
  ```markdown
  # <Game Title> (`<rom>`)

  - **状態 / Status**: ⚠️ 一部制約・設定あり / Playable with limitations
  - **1人用（1画面）表示の設定手順**:
    - MAME: ...
    - FBNeo: ...
  - **キー対応状況・制約**:
    - 不足キー / 使用不可操作: ...
  ```

### 3. 一覧テーブルの更新

すべてのチェック・更新が終わったら、一覧を再生成して詳細ページへのリンクを自動反映する：

```bash
make readme_mame   # MAME側のみ更新する場合
make readme_fbneo  # FBNeo側のみ更新する場合
make readme        # 両方更新する場合
```
