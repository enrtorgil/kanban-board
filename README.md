<picture>
  <source media="(prefers-color-scheme: dark)" srcset="public/img/readme/kanban-board-dark-theme.png">
  <img src="public/img/readme/kanban-board-light-theme.png" alt="KanbanBoard" width="100%">
</picture>

Open-source, Jira-style kanban board. Plan projects in columns, track every task and keep your data yours: use it with an account, as a guest, or move whole projects between installations as JSON.

## Features

### Boards

- One board per project, with task keys like `WEB-12`
- Columns you can add, rename, reorder and color, with optional WIP limits and "done" columns that close tasks
- Drag and drop with mouse or touch, quick add at the bottom of each column and a move menu on every card
- Filters by text, assignee, type, priority and label, plus collapsible columns
- Start from a basic or a software template, or load a sample project to look around

### Tasks

- Types (task, story, bug, improvement) and five priority levels
- Assignee, labels, start and due dates, estimate in points
- Markdown descriptions and comments
- Subtasks with progress
- Full history of every change

### Contacts

- Tasks are assigned to contacts, not to user accounts, so the board works offline or for a team without logins

### Accounts and data

- Sign up to keep your projects, or continue as a guest: guest sessions are removed after 24 hours without activity, and can be turned into an account at any time
- Import and export one or all projects as JSON, with columns, labels, contacts, tasks, subtasks and comments
- Dashboard with open, done and overdue tasks, upcoming due dates and recent activity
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
