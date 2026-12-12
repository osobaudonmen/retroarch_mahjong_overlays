# Minasan no Okagesamadesu! Dai Sugoroku Taikai (`minasan`)

This is a NeoGeo (MVS) mahjong game that supports **standard gamepad (joystick + buttons) controls** in addition to a mahjong control panel. Therefore, a dedicated mahjong overlay is **not required / excluded (`➖`)**.

## How to Enable Gamepad Controls (From Default Settings)

### MAME (`mame_libretro.so`)

By default in MAME, the controller type is set to `Mahjong Panel`. Change the DIP switch as follows:

1. Launch the game with default settings.
2. Press **`Tab`** to open the MAME menu.
3. Select **`DIP Switches`**.
4. Change **`Controller`** from **`Mahjong Panel`** (default) to **`Joystick`** (using Left/Right).
5. Select **`Reset System`** in the same menu (or press **`F3`**) to apply the change. You can now play with a standard gamepad (D-pad + buttons).

> [!NOTE]
> Once changed, MAME saves this setting to `cfg/minasan.cfg`, so you do not need to repeat these steps on future launches.

### FinalBurn Neo (`fbneo_libretro.so`)

In FBNeo, **gamepad controls work out of the box with default settings** (no configuration changes needed).

- If gamepad controls do not work, open the RetroArch Quick Menu (`F1`) → `Core Options` and verify that **`Mahjong control panel`** is set to **`Off`** (default).
