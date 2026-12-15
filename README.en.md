# RetroArch Mahjong Overlay

[日本語](./README.md) | [English](./README.en.md)

## Overview

Playing mahjong games on RetroArch's MAME/FBNeo can be difficult on devices without a physical keyboard, such as smartphones.
To help with this, I created a dedicated OSD overlay for mahjong games.

## Usage

1. Download
   - Visit the repository's [Releases page](https://github.com/osobaudonmen/retroarch_custom_overlays/releases).
   - Download the ZIP file from the latest release.
2. Extract & Install
   - Extract the downloaded ZIP file.
   - Copy the `mahjong/` directory from the archive into RetroArch's `overlays/` directory.
3. Apply
   - Open the game's Quick Menu.
   - Select "On-Screen Overlay" then "Overlay Preset".
   - In the file browser, choose the appropriate overlay file from the copied `overlays/mahjong/` directory.

## Important notes

- To prevent tile and button misalignment on wide screens (smartphones, etc.), disable "Overlay Auto-scaling" in "Quick Menu > On-Screen Overlay".
- When using portrait orientation, Android RetroArch aligns the game screen to the top by default, whereas Linux / Windows RetroArch centers it vertically, which can cause the bottom overlay buttons to overlap the game screen. On Linux / Windows in portrait mode, set "Viewport Anchor Bias Y" to `0.00` under "Settings > Video > Scaling" (or set `video_viewport_bias_y = "0.000000"` in `retroarch.cfg`) to align the game screen to the top.
- Multi-screen games (e.g. `hotgmck`, `fromanc2`) must be set to single-screen mode via MAME's Video Options (see Notes and each game's detail page).
- Some FBNeo versions have a bug where overlay keyboard input does not work as expected; modifying the core may be necessary.
- The BET button is `3` in MAME and `2` in FBNeo. Because more MAME games require the BET button, the overlays use `3`.

## Overlay description

Mahjong overlays for MAME/FBNeo are provided in:

```
overlays/mahjong/
```

The directory contains per-game `cfg` files tuned for button placement and the images used by the overlays.
Configuration files are named `mahjong_(ROM_filename).cfg`.

### Layer structure

The mahjong overlay uses five layers:

1. Regular button layer (landscape)
   - Buttons are placed in the left and right margins when the device is in landscape orientation.

2. Regular button layer (portrait)
   - Buttons are placed in the bottom margin when the device is in portrait orientation.

3. Tile button layer (with labels)
   - Tap tiles directly to discard, or tap the N position to draw a tile.
   - Semi-transparent labels A–N are shown at tappable positions.

4. Tile button layer (without labels)
   - Same functionality as the labeled layer but hides labels for better visibility.
   - Buttons over tiles are transparent.

5. Empty layer
   - A blank layer to use when overlays obstruct important information.

When "Overlay Auto-rotation" is enabled in "Quick Menu > On-Screen Overlay", the regular button layer switches automatically according to the screen aspect ratio.

### System buttons

|Button|Description|
|---|---|
|<img src="overlays/mahjong/settings.png" width="25">| Toggle menu |
|<img src="overlays/mahjong/pause.png" width="25">| Pause/Resume |
|<img src="overlays/mahjong/forward.png" width="25">| Toggle fast-forward |
|<img src="overlays/mahjong/landscape.png" width="25">| Shown when the landscape regular button layer is active; pressing switches to the portrait layer. When auto-rotation is enabled this is controlled automatically and pressing has no effect. |
|<img src="overlays/mahjong/portrait.png" width="25">| Shown when the portrait regular button layer is active; pressing switches to the landscape layer. When auto-rotation is enabled this is controlled automatically and pressing has no effect. |
|<img src="overlays/mahjong/layers.png" width="25">| Switch layers |
|<img src="overlays/mahjong/coin.png" width="25">| Insert coin |
|<img src="overlays/mahjong/play.png" width="25">| Start game |

### Game buttons

|Button|Description|
|---|---|
|<img src="templates/mahjong/en/chi.png" width="50">| Chi |
|<img src="templates/mahjong/en/pon.png" width="50">| Pon |
|<img src="templates/mahjong/en/kan.png" width="50">| Kan |
|<img src="templates/mahjong/en/reach.png" width="50">| Reach |
|<img src="templates/mahjong/en/z.png" width="50">| Win (Ron/Tsumo) |
|<img src="overlays/mahjong/bet.png" width="50">| BET |
|<img src="overlays/mahjong/ff.png" width="50">| Flip Flop |
|<img src="overlays/mahjong/lc.png" width="50">| Last Chance (continuation/retry chance after a round) |
|<img src="overlays/mahjong/score.png" width="50">| Take Score (collect points and end double-up) |
|<img src="overlays/mahjong/wup.png" width="50">| Double Up (wager won points in a double-up game) |
|<img src="overlays/mahjong/big.png" width="50">| Big (choose "Big" in double-up) |
|<img src="overlays/mahjong/small.png" width="50">| Small (choose "Small" in double-up) |

## Mahjong game list

I prepared lists of mahjong games from FBNeo and MAME DAT files.
Games are sorted by manufacturer and release year, taking into account similarities in control layouts.

- Overlays in this project are designed for single-screen (1-player) mode even for games that support dual-screen versus play. For games that require switching to a single-screen layout, setup instructions are documented on each game's detail page.
- Depending on special key requirements and setup needs, games are categorized as fully playable (`✅`), setup required (`⚙️`), limited (`⚠️`), unplayable (`❌`), or overlay not yet created (empty), with links to detail pages where applicable.
- Games that support standard gamepad controls do not require an overlay and are marked as excluded (`➖`).

### FBNeo

Mahjong games compiled from FBNeo DAT files and source (clones are excluded, except one working clone is included as an alternative when the parent set is non-working).

[FBNeo mahjong game list](mj_fbneo.en.md)

### MAME

Mahjong games extracted from MAME DAT files with the following conditions:

- Not a device
- Working
- Not a clone (if a parent set is non-working, one working clone is included as an alternative)
- Has a "mahjong" type controller with 19 or more buttons (excluding 30)

[MAME mahjong game list](mj_mame.en.md)

## Notes

### How to navigate the MAME options menu

Even without a physical keyboard (such as on a smartphone), you can open and navigate the MAME options menu using the following steps:

1. Temporarily select a keyboard overlay (e.g., the standard `overlays/keyboards/US-101`).
2. Press `Tab` to open the MAME options menu (use the D-pad and `Enter` to navigate).
3. After changing the settings, press `Esc` (or `Tab`) until the menu closes, then switch back to the mahjong overlay.

### How to display dual-screen games in single-screen mode on MAME

1. Open the MAME options menu and select "Video Options" → "Screen #0".
2. Choose a single-screen view mode supported by the game, such as "Screen 0 Standard (4:3)" (see each game's detail page for details).
3. Close the menu to return to the game.

### How to enable joystick controls for NeoGeo mahjong games on MAME

1. Open the MAME options menu and select "DIP Switches".
2. Set "Controller" to "Joystick".
3. Select "Reset System" to restart the game, then close the menu.

Note: gamepad button mapping may not be set correctly; keyboard input may still be required.

Keyboard mappings:
- `Coin1`: `5`
- `Start1`: `1`
- Directions + actions: `ABCDEF` (or `HIJKLM`) correspond to Up Down Left Right A B

### How to enable joystick controls for NeoGeo mahjong games on FBNeo

Change the core option as follows:

1. Open the RetroArch menu.
2. Open "Core Options".
3. Open "DIP Switches".
4. Turn off "Mahjong control panel".
5. Restart the game.

Unlike MAME, this setting alone allows control via gamepad.

### MAME/FBNeo key bindings

|Button|MAME|FBNeo|
|---|---|---|
|A-N        |A-N        |A-N|
|Kan        |Left Ctrl  |Left Ctrl|
|Pon        |Left Alt   |Left Alt|
|Chi        |Space      |Space|
|Reach      |Left Shift |Left Shift|
|Ron        |Z          |Z|
|Flip Flop  |Y          |Y|
|Last Chance|Right Alt  |Right Alt|
|Bet        |3          |2|
|Take Score |Right Ctrl |Right Ctrl|
|Double Up  |Right Shift|Right Shift|
|Big        |Enter      |Enter|
|Small      |Backspace  |Backspace|

- https://docs.mamedev.org/usingmame/defaultkeys.html#default-mahjong-and-hanafuda-keys
- https://github.com/libretro/FBNeo/blob/master/src/burner/libretro/retro_input.cpp
