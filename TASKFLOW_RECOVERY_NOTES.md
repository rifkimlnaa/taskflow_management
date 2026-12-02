# TaskFlow recovery build

This source was reconstructed from the uploaded GitHub baseline and the feature/workflow context from prior development. It is a recovery build, not an exact byte-for-byte copy of the lost local files.


## Restored features
- Dashboard overview statistics (total, pending, in progress, completed, overdue, due soon)
- Weekly completed-task bar visualization, priority summary, subtask progress, recent activity, upcoming tasks, project overview
- Task CRUD, search, status/priority filters, deadline indicators, project association
- Project CRUD, colored project cards, task counts/progress, project detail view
- Monthly calendar with deadline dots and selected-day agenda
- Subtask create/toggle/delete
- Activity log entries for task/project/subtask events
- Smart Task Prioritization score and next-task recommendation
- Focus Mode filtering to recommended task
- Focus timer with 15/25/45/60-minute presets, pause, reset, and completion toast

## Setup on Linux
1. Extract the ZIP and enter the project directory.
2. Copy `.env.example` to `.env` and adjust the database settings if needed.
3. Install dependencies:
   ```bash
   composer install
   npm install
   ```
4. Generate the app key and run migrations:
   ```bash
   php artisan key:generate
   php artisan migrate
   ```
5. Start the development server and Vite:
   ```bash
   composer run dev
   ```

If the `composer run dev` script is not available in your terminal setup, run `php artisan serve` and `npm run dev` in two separate terminals.

## Verification note
PHP syntax was checked for the recovered controllers, models, routes, and migrations. The Vue/TypeScript build was not run because `node_modules` is not included in the source ZIP and dependencies have not been installed in this environment. Please run `npm install` and `npm run types:check` / `npm run build` after extraction to validate the frontend locally.
