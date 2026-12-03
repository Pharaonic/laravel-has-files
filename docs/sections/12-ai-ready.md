## AI Ready

Has Files is AI ready. It ships [Laravel Boost](https://laravel.com/docs/boost) resources, so the coding agent in your application (Claude Code, Cursor, Codex, Copilot, Gemini CLI, Junie…) knows how to use the package.

### Install

With Laravel Boost in your application, run:

```bash title="Terminal" no-line-numbers
php artisan boost:install
```

Boost lists the packages in `vendor/` that ship Boost resources: select `pharaonic/laravel-has-files`, and Boost adds its resources for the agents you choose. With `--no-interaction`, Boost installs only the packages already listed in `boost.json` (under `"packages"` on Boost 2, under `"guidelines"` on Boost 1).

| Your application | Boost release | Installed from this package |
| --- | --- | --- |
| Laravel 10.49 or later | Boost 1.x (1.8 or later) | The guideline only: Boost 1 has no package skills |

Earlier Laravel 10 releases have no Boost release that installs package guidelines. The `has-files-development` skill ships with the package for Boost 2, which needs Laravel 11.45.3, 12.41.1 or 13.

After updating the package, refresh them with:

```bash title="Terminal" no-line-numbers
php artisan boost:update
```

### What the Agent Learns

| Resource | Loaded | Covers |
| --- | --- | --- |
| Guideline (`resources/boost/guidelines/core.blade.php`) | In every session | Declaring fileables, `$fillable`, reading with `file()`, accepted inputs, opt-in processing, eager loading and validation errors |
| Skill `has-files-development` (Boost 2) | When the agent attaches, reads or manages model files | Every definition setting and processing method, saving with the model, both handlers, ordering, activation, metadata, reused uploads, events, scopes, the configuration, pitfalls and testing |

:::tip Keep Them Current
Add `@php artisan boost:update --ansi` to your Composer `post-update-cmd` scripts so the agent always matches the installed release.
:::
