# Laravel Sub-Agents Demo

A small demo app that accompanies my video on **sub-agents in the Laravel AI SDK**.

📺 **Watch the video:** https://youtu.be/Ub-LhKqjfLg

## What this shows

Two specialist support agents — **billing** and **technical** — each backed by its own
database lookup tool. You can chat with either one on its own, or talk to a **main support
agent** that classifies your request and delegates to the right specialist by using the two
agents as tools. It's the same orchestration pattern you'd reach for as your number of tools
and domains grows.

## Running the demo

```bash
# Talk to a specialist directly
php artisan support:chat --agent=billing
php artisan support:chat --agent=technical

# Talk to the main agent that delegates to both
php artisan support:chat --agent=main
```

Leave off `--agent` to pick one interactively. The command prints live `> Agent:` / `> Tool:`
lines so you can watch the delegation happen.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

Set your provider key (e.g. `OPENAI_API_KEY`) in `.env` before chatting.

## Learn more

- **Laravel AI SDK:** https://github.com/laravel/ai
- **Laravel AI SDK documentation:** https://laravel.com/docs/ai-sdk
