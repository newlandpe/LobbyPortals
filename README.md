# LobbyPortals

Block portals for Axolotl-PM lobbies: a player touches a portal and a command runs.

## Installation

Put the plugin folder into `plugins/` (running from source requires DevTools) or build a `.phar` from it.

## Example

```
/portal create survival
(break two opposite blocks, they stay in place)
/portal command survival player transferserver example.com 19132
/portal done
```

## Commands

| Command | Action |
|---|---|
| `create <name>` / `edit <name>` | start editing |
| `mode <wall\|fill>` | wall (including diagonal) or filled volume |
| `pos` | select the block you are standing in (if a block cannot be broken) |
| `remove` | toggle removing canvases by breaking a block |
| `undo` | remove the last canvas |
| `done` | finish editing |
| `command <name> <player\|console> <command>` | set the command, `{player}` is replaced with the player name |
| `delete <name>` / `list` | delete a portal / list all |
