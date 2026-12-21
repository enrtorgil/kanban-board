<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/readme/banner-dark.gif">
  <img src="docs/readme/banner-light.gif" alt="KanbanBoard" width="100%">
</picture>

Open-source kanban board. Plan projects in columns, track every task and keep your data yours: use it with an account, as a guest, or move whole projects between installations as JSON.

## Features

### Boards

- One board per project, and every task gets an ID from the project key and a number, like `WEB-12`
- Home opens your favorite board, or the last one you worked on
- Columns you can add, rename, reorder and color, with optional WIP limits and "done" columns that close tasks
- Drag and drop with mouse or touch, quick add at the bottom of each column and a move menu on every card
- Filters by text, assignee, priority and label, plus collapsible columns
- Start from a basic or a software template, or load a sample project to look around

### Tasks

- Five priority levels, assignee, labels, start and due dates, estimate in points
- Markdown descriptions and comments
- Subtasks with progress
- Full history of every change
- Alerts for overdue tasks, tasks due today or tomorrow and columns over their WIP limit
- Summary with open, done and overdue tasks, upcoming due dates and recent activity

### Contacts

- Tasks are assigned to contacts, not to user accounts, so the board works offline or for a team without logins

### Accounts and data

- Sign up to keep your projects, or continue as a guest: guest sessions are removed after 24 hours without activity, and can be turned into an account at any time
- Import and export one or all projects as JSON, with columns, labels, contacts, tasks, subtasks and comments
- Optional demo mode (`APP_DEMO=true`): one-click accounts and a nightly reset

### Everywhere

- Light and dark themes and 14 color palettes
- English and Spanish
- Admin panel to manage users and turn registration and guest access on or off
- No external requests: fonts and assets are served locally

---

<div align="center">

**Built with ❤️ using Laravel**

</div>
