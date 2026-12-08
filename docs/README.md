# AhmCho\Telegram Documentation

This is the documentation for **AhmCho\Telegram**. It is a PHP 8.5+ framework for Telegram bots. It has no external dependencies, and it has one route to the Telegram API.

If you already write Telegram bots in PHP, start with [Quickstart](04-quickstart.md). If you are new to Telegram bots, start with the [Introduction](01-introduction.md).

> The project root has a `README.md` with a short overview and a feature list. It also has a `CLAUDE.md` with architecture notes for contributors. This `docs/` folder explains how to use the framework.

---

## Table of Contents

### Getting Started

1. [Introduction](01-introduction.md): what the framework is, why it exists, and which problems it solves
2. [Installation](02-installation.md): Composer, manual install, requirements, and folder layout
3. [Configuration](03-configuration.md): `BotConfig`, `.env`, and immutable mutators
4. [Quickstart](04-quickstart.md): your first bot in long-polling mode and in webhook mode

### Core Concepts

5. [The Bot Facade](05-the-bot-facade.md): `TelegramBot`, `api()`, and the accessors
6. [Sending Messages](06-sending-messages.md): the typed send and edit methods in detail
7. [Formatting Text](07-formatting-text.md): MarkdownV2 and HTML, auto-escaping, and `ParseMode`
8. [Keyboards](08-keyboards.md): inline keyboards, reply keyboards, and buttons

### Working With Telegram Features

9. [Media & Files](09-media-and-files.md): photos, documents, albums, and downloads
10. [Commands](10-commands.md): the command router and middleware
11. [Webhooks](11-webhooks.md): receiving updates over HTTP and securing the endpoint
12. [Chats & Administration](12-chats-and-administration.md): chat information, permissions, bans, and menu buttons
13. [Polls, Inline Mode & Topics](13-polls-inline-topics.md): polls, inline result builders, and forum topics
14. [Invite Links](14-invite-links.md): creating and managing chat invite links
15. [Games & Payments](15-games-and-payments.md): games, invoices, and pre-checkout

### Advanced

16. [Bulk Operations & Broadcasting](16-bulk-operations.md): sending to many chats in parallel
17. [Retry & Resilience](17-retry-and-resilience.md): automatic retry with backoff
18. [Error Handling](18-error-handling.md): the exception types and how to catch them
19. [Logging](19-logging.md): the logger contract, `NullLogger`, and log levels
20. [HTTP Clients](20-http-clients.md): `CurlHttpClient`, concurrency, and writing your own client

### Digging Deeper

21. [Testing](21-testing.md): `MockHttpClient` and how to test a bot built on this framework
22. [Cookbook](22-cookbook.md): complete recipes for album uploads, broadcasts, forum bots, and more

### Reference

23. [Upgrading to 2.0](23-upgrading.md): every removed call and its replacement

---

## How to Read This Documentation

Each page stands on its own, and it also builds on the pages before it. Each page ends with Previous and Next links. Read the pages in order, or use the table of contents to go to one topic.

The code examples use the current public API of this framework. Each example can be copied and adapted for your bot.

Start with [Introduction →](01-introduction.md).
