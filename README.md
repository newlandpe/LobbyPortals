<img src=".github/logo.png" align="right" width="128" alt="LobbyPortals logo">

# LobbyPortals

[![Build](https://github.com/newlandpe/LobbyPortals/actions/workflows/build.yml/badge.svg)](https://github.com/newlandpe/LobbyPortals/actions/workflows/build.yml)

LobbyPortals is an Axolotl-PM lobby plugin that turns any blocks into portals which run a command when a player touches them.

## Features

- **Free-Form Portals:** Combine any number of walls, rows, diagonals and filled volumes, each defined by two points.
- **Visual Editing:** See the portal you are editing in lime glass and other portals in red; only the editor sees the preview.
- **Overlap Protection:** A canvas cannot cover blocks of another portal.
- **Commands:** Run a command as the player or as the console.
- **Localization:** Includes English and Ukrainian translations and selects a language using the player's client locale, with a configurable fallback.

## Commands & Permissions

| Command | Permission | Default | Description |
| --- | --- | --- | --- |
| `/portal create <name>` | `lobbyportals.command.admin` | `op` | Create a portal in the current world and start editing it. |
| `/portal edit <name>` | `lobbyportals.command.admin` | `op` | Edit an existing portal. |
| `/portal mode <wall\|fill>` | `lobbyportals.command.admin` | `op` | Choose a wall (including diagonal) or a filled volume. |
| `/portal pos` | `lobbyportals.command.admin` | `op` | Select the block you are standing in. |
| `/portal remove` | `lobbyportals.command.admin` | `op` | Toggle removing canvases by breaking a block. |
| `/portal undo` | `lobbyportals.command.admin` | `op` | Remove the last canvas. |
| `/portal done` | `lobbyportals.command.admin` | `op` | Finish editing. |
| `/portal command <name> <player\|console> <command>` | `lobbyportals.command.admin` | `op` | Set the command; `{player}` is replaced with the player name. |
| `/portal delete <name>` | `lobbyportals.command.admin` | `op` | Delete a portal. |
| `/portal list` | `lobbyportals.command.admin` | `op` | List all portals. |

## Usage

```
/portal create survival
(break two opposite blocks, they stay in place)
/portal command survival player transferserver example.com 19132
/portal done
```

Edit in creative mode: adventure mode usually does not let the client break blocks.

## Installation

To get started with LobbyPortals, follow these steps:

1. Download `LobbyPortals.phar` from the [Build workflow artifacts](https://github.com/newlandpe/LobbyPortals/actions/workflows/build.yml) or the [Releases page](https://github.com/newlandpe/LobbyPortals/releases).
2. Place `LobbyPortals.phar` in your server's `plugins/` directory.
3. Start the server. The plugin creates its configuration and locale files in `plugin_data/LobbyPortals/`.

The required virion (`libLanguage`) is declared in `.poggit.yml` and included in the built PHAR.

## Configuration

`plugin_data/LobbyPortals/config.yml`:

```yaml
# Fallback locale used when a player's client locale is unavailable.
language: en_US

# Maximum number of blocks in a single canvas
max-canvas-blocks: 4096
```

Portals are stored in `plugin_data/LobbyPortals/portals.yml`.

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the CSSM Unlimited License v2.0 (CSSM-ULv2). Please note that this is a custom license. See the [LICENSE](LICENSE) file for details.
