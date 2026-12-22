<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/readme/banner-dark.gif">
  <img src="docs/readme/banner-light.gif" alt="KanbanBoard" width="100%">
</picture>

Open-source kanban board. Plan projects in columns, track every task and keep your data yours: use it with an account, as a guest, or move whole projects between installations as JSON.

## Features

### Boards

- One board per project, and every task gets a number inside it, like `#12`
- The dashboard opens your favorite board, or the last one you worked on
- Columns you can add, rename, reorder and color, with optional WIP limits and "done" columns that close tasks
- Drag and drop with mouse or touch, quick add at the bottom of each column and a move menu on every card
- Filters by text, assignee, priority, due date and label, plus collapsible columns
- Start from a basic or a software template, or load a sample project to look around

### Tasks

- Five priority levels, several assignees, labels, start and due dates, estimate in points
- Markdown descriptions and comments
- Subtasks with progress
- Full history of every change
- Alerts for overdue tasks, tasks due today or tomorrow and columns over their WIP limit
- Summary with open, done and overdue tasks, upcoming due dates and recent activity

### Teams

- Share a project with other accounts by email, as editor or viewer; people without an account get a one-time invitation link
- Open boards pick up the changes of other members every few seconds, without reloading
- A save made on an outdated task is refused instead of overwriting someone else's change
- Tasks are assigned to contacts; members join the owner's contacts, so people with and without an account sit side by side

### Accounts and data

- Sign up to keep your projects, or continue as a guest: guest sessions are removed after 24 hours without activity, and can be turned into an account at any time
- Import and export one or all projects as JSON, with columns, labels, contacts, tasks, subtasks and comments; an import can replace the project it came from instead of adding a copy
- Optional demo mode (`APP_DEMO=true`): guests only, no sign-up, and a nightly reset

### Everywhere

- Light and dark themes and 14 color palettes
- English and Spanish
- Admin panel to manage users and turn registration and guest access on or off
- No external requests: fonts and assets are served locally

## Support

If KanbanBoard is useful to you, you can support its development on **[GitHub Sponsors](https://github.com/sponsors/enrtorgil)**.

## License

Released under the [GNU Affero General Public License v3.0](LICENSE). You can use, study and change it; if you share a modified version, or run one for others over a network, its source code has to be published under the same license.

---

<div align="center">

**Built with ❤️ using Laravel**

</div>
