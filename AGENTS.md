# AGENTS.md

このファイルは、AIエージェント（Claude Code 等）がこのリポジトリで作業する際の共通ルール・慣習をまとめたものです。

## 基本ルール

- 会話は日本語で行うこと。
- プロジェクト外のファイルを無断で編集しないこと。
- 環境依存のパス・設定（`emulator.exe`、`adb.exe`、AVD名、ローカルROMパス等）はリポジトリにコミットしないこと。
  - ローカル設定は `config/avd.local.json`（`.gitignore` 対象）または `~/.config/retroarch_custom_overlays/avd.json` に保存する。
  - スキーマのテンプレートは [config/avd.example.json](config/avd.example.json) を参照すること。

## 配布物・オーバーレイ規約

- MAME / FBNeo 向け麻雀オーバーレイは `overlays/mahjong/` に配置する。
- `.cfg` ファイルの命名規則は `mahjong_<ROM名>.cfg`。
- `overlays/mahjong/` の `.cfg` は [templates/mahjong/games.json](templates/mahjong/games.json) と [templates/mahjong/mahjong.tmpl](templates/mahjong/mahjong.tmpl) から `make mahjong` で生成する（直接手編集せず、テンプレート／定義側を更新する）。
- GitHub Actions（`.github/workflows/build-and-release.yml`）が `main` への push 時に日本語版・英語版（`templates/mahjong/en/*.png` で置換）のリリースアーカイブを自動ビルドする。

## ドキュメント・リスト管理

- `README.md`（日本語）と `README.en.md`（英語）は内容を同期する（`README.md` はですます調、誤字脱字・表記揺れに注意）。
- `mj_fbneo.md` / `mj_fbneo.en.md` と `mj_mame.md` / `mj_mame.en.md` はそれぞれ日英の対応ゲーム一覧。
  - `make readme_mame`: MAME XML DAT（`mame.dat`）と `templates/mahjong/game_meta.json` から日英を更新。
  - `make readme_fbneo`: FBNeo DAT・ソースコード（`fbneo/`）と `templates/mahjong/game_meta.json` から日英を更新。
- 制約・1画面化手順・ゲームパッド設定手順・プレイ不可理由があるゲームは、個別詳細ページ（日本語 `docs/games/<rom>.md`、英語 `docs/games/<rom>.en.md`）を作成すると一覧の `Notes` 列に自動リンクされる。
  - **2画面構成のゲーム**で設定により1人プレイヤー向けの1画面表示にできる場合は、1画面化手順の詳細ドキュメントを作成し、1画面表示向けのオーバーレイを作成すること。
  - 詳細ページに記載する設定手順は、**各種設定（MAME の `cfg/`・`nvram/` やコアオプション等）がデフォルトの状態からスタートする手順**とすること。また、動作確認・検証時もローカルの非デフォルト設定が残っていないデフォルト状態で検証すること。

## オーバーレイ自動生成・開発ワークフロー

- 設計・改善提案の詳細は [docs/ai_overlay_automation_and_improvements.md](docs/ai_overlay_automation_and_improvements.md) を参照。
- スキルメニュー起動（「オーバーレイ管理を開いて」）は [.agents/skills/overlay-manager/SKILL.md](.agents/skills/overlay-manager/SKILL.md) を参照。
- 新規ゲームの採寸・生成・UI起動（「オーバーレイ生成を開いて」）は [.agents/skills/overlay-generator/SKILL.md](.agents/skills/overlay-generator/SKILL.md) を参照。
- 既存・生成済みオーバーレイのテスト・動作確認は [.agents/skills/overlay-verify/SKILL.md](.agents/skills/overlay-verify/SKILL.md) を参照。
