# RetroArch用麻雀オーバーレイ

[日本語](./README.md) | [English](./README.en.md)

## 概要

RetroArchのMAME/FBNeoで麻雀ゲームをプレイする際、スマートフォンなど物理キーボードのない環境では操作が困難です。
この問題を解決するため、麻雀専用のOSDオーバーレイを作成しました。

## 使い方

1. ダウンロード
  - [リポジトリのReleasesページ](https://github.com/osobaudonmen/retroarch_custom_overlays/releases)にアクセスします。
  - 最新のリリースからZIPファイルをダウンロードします。
2. 解凍・設置
  - ダウンロードしたZIPを解凍します。
  - 解凍したアーカイブ内の`mahjong/`ディレクトリを、RetroArchの`overlays/`ディレクトリの下にコピーします。
3. 適用
  - ゲームのクイックメニューを開きます。
  - 「OSDオーバーレイ」の「オーバーレイプリセット」を選択します。
  - ファイルブラウザでコピーした`overlays/mahjong/`配下から、対応するオーバーレイファイルを選択します。

## 注意事項

- スマートフォンなどの広い画面で牌とボタンがずれる問題を防ぐため、「クイックメニュー > OSDオーバーレイ > オーバーレイの自動スケーリング」は無効にしてください。
- 縦長画面（portrait）を使用する場合、Android 版 RetroArch では標準でゲーム画面が上寄せで表示されますが、Linux / Windows 版では上下中央に表示されるため、下部のオーバーレイボタンとゲーム画面が重なることがあります。Linux / Windows 環境で縦長画面を使用する場合は、「設定 > ビデオ > スケーリング」の「ビューポートアンカーバイアス Y（`Viewport Anchor Bias Y`）」を `0.00` に設定（または `retroarch.cfg` で `video_viewport_bias_y = "0.000000"` を指定）して、ゲーム画面を上寄せにしてください。
- マルチスクリーン対応ゲーム（`hotgmck`、`fromanc2` など）は、MAME の Video Options で1画面表示に設定する必要があります（[メモ](#メモ)および各ゲームの詳細ページを参照）。
- FBNeoの一部のバージョンでは、オーバーレイのキーボード入力が期待通りに動作しない不具合があり、コアの改造が必要となる場合があります。
- BETボタンは、MAMEでは「3」、FBNeoでは「2」に割り当てられていますが、MAMEの方がBETボタンを必要とするゲームが多いため、「3」に統一しています。

## オーバーレイの説明

このリポジトリでは、MAME/FBNeo向けの麻雀ゲーム専用オーバーレイを `overlays/mahjong/` ディレクトリに格納しています。  
ディレクトリ内には、ゲームごとにボタン配置を最適化したcfgファイルと、オーバーレイで使用する画像が含まれています。  
cfgファイルの命名形式は `mahjong_(ROMファイル名).cfg` です。

### レイヤー構成

麻雀用オーバーレイは、以下の5種類のレイヤーで構成されています：

1. 通常ボタンレイヤー（横長画面用）  
   スマートフォンを横向きで使用する際、画面左右の余白にボタンを配置します。

2. 通常ボタンレイヤー（縦長画面用）  
   スマートフォンを縦向きで使用する際、画面下部の余白にボタンを配置します。

3. 牌ボタンレイヤー（ラベルあり）  
   牌を直接タップして切ったり、Nの位置をタップして牌を引くことができます。
   タップ可能な箇所にA～Nのラベルを半透明で表示します。

4. 牌ボタンレイヤー（ラベルなし）  
   ラベルありと同様の機能を持ちますが、視認性を重視してラベルを表示しません。
   牌に重ねたボタンは透明です。

5. 空レイヤー  
   ボタンの重なりで情報が見づらい場合などに使用する、何も表示しないレイヤーです。

「クイックメニュー > OSDオーバーレイ > オーバーレイの自動回転」を有効にすると、画面の縦横比に応じて通常ボタンレイヤーが自動的に切り替わります。

### システムボタン

|ボタン|説明|
|---|---|
|<img src="overlays/mahjong/settings.png" width="25">| メニューを切り替えます |
|<img src="overlays/mahjong/pause.png" width="25">| 一時停止・再開 |
|<img src="overlays/mahjong/forward.png" width="25">| 早送りを切り替えます |
|<img src="overlays/mahjong/landscape.png" width="25">| 横長画面用の通常ボタンレイヤーが使用されているときに表示され、押すと縦長画面用に切り替わります。<br>オーバーレイの自動回転が有効な場合は自動制御されるため、押しても切り替わりません。 |
|<img src="overlays/mahjong/portrait.png" width="25">| 縦長画面用の通常ボタンレイヤーが使用されているときに表示され、押すと横長画面用に切り替わります。<br>オーバーレイの自動回転が有効な場合は自動制御されるため、押しても切り替わりません。 |
|<img src="overlays/mahjong/layers.png" width="25">| レイヤーを切り替えます |
|<img src="overlays/mahjong/coin.png" width="25">| コインを投入します |
|<img src="overlays/mahjong/play.png" width="25">| ゲームをスタートします |

### ゲームボタン

|ボタン|説明|
|---|---|
|<img src="overlays/mahjong/chi.png" width="50">| チー |
|<img src="overlays/mahjong/pon.png" width="50">| ポン |
|<img src="overlays/mahjong/kan.png" width="50">| カン |
|<img src="overlays/mahjong/reach.png" width="50">| リーチ |
|<img src="overlays/mahjong/z.png" width="50">| アガリ（ロン/ツモ 等） |
|<img src="overlays/mahjong/bet.png" width="50">| BET ボタン |
|<img src="overlays/mahjong/ff.png" width="50">| Flip Flop ボタン |
|<img src="overlays/mahjong/lc.png" width="50">| Last Chance ボタン（敗北時・和了後の継続チャンスなど） |
|<img src="overlays/mahjong/score.png" width="50">| Take Score ボタン（ダブルアップを終了して得点確定） |
|<img src="overlays/mahjong/wup.png" width="50">| Double Up ボタン（獲得点数を賭けたダブルアップ） |
|<img src="overlays/mahjong/big.png" width="50">| Big ボタン（ダブルアップ時の「大」選択） |
|<img src="overlays/mahjong/small.png" width="50">| Small ボタン（ダブルアップ時の「小」選択） |

## 麻雀ゲームリスト

FBNeoとMAMEのDATファイルから麻雀系のゲームの一覧を作成しています。  
操作レイアウトの類似性を考慮して、製造元と発売年でソートしています。

- 本プロジェクトのオーバーレイは、対戦画面を持つゲームでも一人用（1画面）前提で作成しています。設定で一人用の画面に切り替える必要があるゲームについては、各ゲームの詳細ページに手順を記載しています。
- 特殊キーの有無や設定の要否により、対応状況を「完全対応（`✅`）」「要設定（`⚙️`）」「制約あり（`⚠️`）」「プレイ不可（`❌`）」「未作成（空欄）」に分類し、設定手順や制約があるゲームは詳細ページへリンクしています。
- ゲームパッドで操作可能なタイトルはオーバーレイ不要のため対象外（`➖`）としています。

### FBNeo

FBNeoのDATファイルとソースコードから麻雀系のゲームを抽出しています（クローンは除外し、親セットが動作しない場合は動作するクローンを1つ代替として含みます）。

[FBNeoの麻雀ゲームリスト](mj_fbneo.md)

### MAME

MAMEのDATファイルから以下の条件で麻雀系のゲームを抽出しています：

- デバイスではないこと
- 正常に動作すること
- クローンではないこと（親セットが動作しない場合は動作するクローンを1つ代替として含む）
- 麻雀タイプのコントローラーを持ち、19個以上（30個を除く）のボタンを持つこと

[MAMEの麻雀ゲームリスト](mj_mame.md)

## メモ

### MAMEのオプションメニューを操作する方法

スマートフォンなど物理キーボードがない環境でも、以下の共通手順で MAME のオプションメニュー（設定画面）を操作できます：

1. OSDオーバーレイでキーボード（標準の`overlays/keyboards/US-101`など）を一時的に選択します。
2. `Tab`キーを押してMAMEのオプションメニューを表示します（メニュー内は十字キーと`Enter`キーで操作します）。
3. 必要な設定を変更したあと、メニューが閉じるまで`Esc`キー（または`Tab`キー）を押し、元の麻雀オーバーレイに戻します。

### MAMEの2画面ゲームを1画面表示にする方法

1. MAMEのオプションメニューを開き、「Video Options」→「Screen #0」を選択します。
2. 「Screen 0 Standard (4:3)」など、各ゲームに対応した1画面表示モードを選択します（詳細は各ゲームの詳細ページを参照してください）。
3. メニューを閉じてゲーム画面に戻ります。

### MAMEのNeoGeo麻雀ゲームをジョイスティック操作にする方法

1. MAMEのオプションメニューを開き、「DIP Switches」を選択します。
2. 「Controller」を「Joystick」に設定します。
3. 「Reset System」でゲームを再起動し、メニューを閉じます。

ただし、ゲームパッドのボタン割り当てが正しく設定されていない場合があり、その場合はキーボードでの操作が必要になることがあります。

キーボードでの対応は以下の通りです。
- `Coin1`: `5`キー
- `Start1`: `1`キー
- 方向キー＋アクション: `ABCDEF`キー（または`HIJKLM`キー）が「上・下・左・右・A・B」に対応します。

### FBNeoのNeoGeo麻雀ゲームをジョイスティック操作にする方法

次の手順でジョイスティック操作に変更できます。

1. RetroArchのメニューを開きます。
2. 「コアオプション」を開きます。
3. 「DIP Switches」を開きます。
4. 「Mahjong control panel」をオフにします。
5. ゲームを再起動します。

MAMEと異なり、この設定だけでゲームパッドでの操作が可能になります。

### MAME/FBNeoのキーバインド

|ボタン|MAME|FBNeo|
|---|---|---|
|A-N        |A-N        |A-N|
|カン       |Left Ctrl  |Left Ctrl|
|ポン       |Left Alt   |Left Alt|
|チー       |Space      |Space|
|リーチ     |Left Shift |Left Shift|
|ロン       |Z          |Z|
|Flip Flop  |Y          |Y|
|Last Chance|Right Alt  |Right Alt|
|Bet        |3          |2|
|Take Score |Right Ctrl |Right Ctrl|
|Double Up  |Right Shift|Right Shift|
|Big        |Enter      |Enter|
|Small      |Backspace  |Backspace|

- https://docs.mamedev.org/usingmame/defaultkeys.html#default-mahjong-and-hanafuda-keys
- https://github.com/libretro/FBNeo/blob/master/src/burner/libretro/retro_input.cpp
