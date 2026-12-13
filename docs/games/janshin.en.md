# Janshin Densetsu - Quest of Jongmaster (`janshin`)

This is a NeoGeo (MVS) mahjong game. It is **fully playable out of the box with this repository's mahjong overlay (`mahjong_janshin.cfg`, `✅`)**, and can also be switched to **standard gamepad (joystick + buttons) controls** via DIP switch settings.

## How to Enable Gamepad Controls (From Default Settings)

### MAME (`mame_libretro.so`)

By default in MAME, the controller type is set to `Mahjong Panel`. To use a gamepad, change the DIP switch as follows:

1. Launch the game with default settings.
2. Press **`Tab`** to open the MAME menu.
3. Select **`DIP Switches`**.
4. Change **`Controller`** from **`Mahjong Panel`** (default) to **`Joystick`** (using Left/Right).
5. Select **`Reset System`** in the same menu (or press **`F3`**) to apply the change and switch to gamepad controls (D-pad + buttons).

> [!NOTE]
> - Once changed, MAME saves this setting to `cfg/janshin.cfg`, so you do not need to repeat these steps on future launches.
> - Depending on your setup, gamepad button mappings may not be configured properly; in that case, keyboard input (`Coin1`: `5`, `Start1`: `1`, Directions + A/B: `ABCDEF` or `HIJKLM`) may be required.

### FinalBurn Neo (`fbneo_libretro.so`)

In FBNeo, **gamepad controls work out of the box with default settings** (no configuration changes needed).

- If gamepad controls do not work, open the RetroArch Quick Menu (`F1`) → `Core Options` and verify that **`Mahjong control panel`** is set to **`Off`** (default).
- To use the mahjong overlay (`mahjong_janshin.cfg`) instead, set `Mahjong control panel` to **`On`** and restart the game.
