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
- `mj_fbneo.md` と `mj_mame.md` は日英共通の対応ゲーム一覧。
  - `make readme_mame`: MAME XML DAT（`mame.dat`）から更新。
  - `make readme_fbneo`: FBNeo DAT とソースコード（`fbneo/`）から更新。

## オーバーレイ自動生成・開発ワークフロー

- 設計・改善提案の詳細は [docs/ai_overlay_automation_and_improvements.md](docs/ai_overlay_automation_and_improvements.md) を参照。
- 新規ゲームの採寸・生成・UI起動（「オーバーレイ生成を開いて」）は [.claude/skills/overlay-generator/SKILL.md](.claude/skills/overlay-generator/SKILL.md) を参照。
- 既存・生成済みオーバーレイのテスト・動作確認は [.claude/skills/overlay-verify/SKILL.md](.claude/skills/overlay-verify/SKILL.md) を参照。
