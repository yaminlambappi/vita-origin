<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const STARTER = <<<'MARKDOWN'
Vita-Origin is a small studio. The person who answers you is the person who builds the work.

We take on chat agents, automations, management systems, web applications, custom software, rescues of broken projects, and short promotional videos. The aim of the current offers is simple: a first paid engagement that a small business can understand and use quickly.

## How a project starts

You book a free 20-minute call. If there is a fit, you get a written scope and a price before any build. We do not publish client names, quotes, or results we do not have. Founding clients can approve an honest case study after delivery. That is how the proof will be earned.

## The name

Vita-Origin. Software & AI Studio. Intelligence, Engineered.
MARKDOWN;

    private const STORY = <<<'MARKDOWN'
A customer asks a question after closing time. A lead waits in a spreadsheet. A team copies the same information into three tools. Vita-Origin takes on the small, persistent problems that make a business harder to run.

## Start with one job

Tell us what takes too long or keeps breaking. It might call for a chat agent that answers common questions, an automation that moves a lead to the right place, or a repair to a tool you already depend on. A focused first project gives you something you can use and evaluate.

## Agree on the finish line

We start with a free 20-minute call. If the work fits, you get a written scope, price, and timeline. You see progress during the build and get the agreed files, access, and handoff notes when it ships.

## Show the work

Founding clients can approve a case study after delivery. It documents the problem, what changed, and what the business can use now.
MARKDOWN;

    public function up(): void
    {
        $this->replace(self::STARTER, self::STORY);
    }

    public function down(): void
    {
        $this->replace(self::STORY, self::STARTER);
    }

    private function replace(string $from, string $to): void
    {
        $page = DB::table('pages')->where('slug', 'about')->first(['id', 'body']);
        if ($page && in_array($page->body, [$from, str_replace("\n", "\r\n", $from)], true)) {
            DB::table('pages')->where('id', $page->id)->where('body', $page->body)->update(['body' => $to]);
        }
    }
};
