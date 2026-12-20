<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Replace only recognizable starter copy. Preserve editorial changes and publication state.
        DB::table('pages')->where('slug', 'about')->whereIn('summary', [
            'An independent studio building premium digital products for founders, creators and teams.',
        ])->update(['summary' => 'An independent software and applied AI studio.']);
        $original = 'Vita-Origin is an independent digital-product company. We design and build templates, starter kits, SaaS boilerplates, business systems and UI/UX asset libraries for people who would rather spend their time on their own work than on rebuilding the same foundations.

## How we work

- **Focused products.** Each product starts from a specific job to be done.
- **Careful engineering.** Clean structure, consistent conventions and sensible defaults.
- **Real documentation.** Setup guides and reference material ship with every product.
- **Versioned releases.** Every update comes with a changelog.

## Buying from Vita-Origin

Checkout and payments are handled securely by [Gumroad](https://gumroad.com). You get instant access to your files after purchase, and your Vita-Origin library keeps your downloads, documentation and license details in one place.

Questions? [Get in touch](/contact).';
        DB::table('pages')->where('slug', 'about')->whereIn('body', [$original, str_replace("\n", "\r\n", $original)])->update(['body' => 'Vita-Origin builds software around the work your team already does. Projects range from campaign pages and promotional video to web applications, APIs and applied AI.

## How we work

Bring a short brief. We agree on scope, timing and price in writing, share work for review, and deliver the agreed files and handoff notes.']);
        DB::table('pages')->where('slug', 'support')->whereIn('summary', [
            'Help with setup, downloads, licensing and purchases.',
        ])->update(['summary' => 'Help with a project, handoff or earlier purchase.']);
        $original = '## Before you contact us

- **Downloads:** your Gumroad receipt email contains your download link. You can also sign in to your [Vita-Origin library](/account) with the email address you purchased with.
- **Documentation:** each product page links to its documentation and installation guide.
- **Common questions:** see the [FAQ](/faq).

## Contact support

Use the [contact form](/contact) and choose **Product support**. Include your order reference (it starts with `LL-` and appears in your confirmation email) or the email address you purchased with, the product name and version, and a description of what you\'re seeing.

## What support covers

Support covers questions about installing and using a product as documented, and problems with downloads or purchases. Custom development and changes to your own code are not included.';
        DB::table('pages')->where('slug', 'support')->whereIn('body', [$original, str_replace("\n", "\r\n", $original)])->update(['body' => '## Contact support

[Contact support](/contact?type=support) with your project name or purchase reference, the email you used and a description of what you need. For earlier digital purchases, include your Gumroad receipt if available.

## Before you write

Check your handoff notes or original receipt. For booking, payment and revision questions, see the [FAQ](/faq).']);
        $page = DB::table('pages')->where('slug', 'delivery-policy')->first();
        if ($page) {
            $body = str_replace([
                'Once Gumroad confirms the payment to us, we email a confirmation with a link to your Vita-Origin library, where your files, documentation and license details are available.',
                'You can request a new library sign-in link at [/account](/account) using your purchase email address. ',
                'through Gumroad and your Vita-Origin library',
            ], [
                'Keep the receipt for future access and support.',
                '',
                'through Gumroad',
            ], $page->body ?? '');
            DB::table('pages')->where('id', $page->id)->where('body', $page->body)->update(['body' => $body]);
        }

        DB::table('posts')->where('status', 'published')->whereRaw("LOWER(TRIM(body)) IN ('body text.', 'body text', '')")->update(['status' => 'draft']);

        foreach ([
            ['How do I pay?', 'Checkout is handled by Gumroad, which accepts major credit and debit cards and PayPal where available. Prices are in US dollars, and any applicable taxes are calculated at checkout.'],
            ['Can I use a discount code?', 'Yes. Enter the code on the product page to see your discounted price, then continue to checkout — the code is applied automatically. Codes may be limited to certain products or dates.'],
            ['How do I get my files after buying?', 'Gumroad emails your receipt with download access immediately. We also email a link to your Vita-Origin library, where your files, documentation and license key (if any) are kept together.'],
            ['How do I sign in to my library?', 'Go to [your account](/account) and enter the email address you purchased with. We will email you a one-time sign-in link — no password needed.'],
            ['Can I use a product for client work?', 'Each product page states its license. Most products allow use in your own and client projects, but not reselling or redistributing the source files. See [Licensing](/licensing) for details.'],
            ['Do I get updates?', 'When a new version of a product you own is released, the updated files are available in your library and through Gumroad, and we email you a summary of what changed.'],
            ['How do I get help?', 'Use the [contact form](/contact) and choose "Product support". Include your order reference so we can help quickly.'],
        ] as [$question, $answer]) {
            DB::table('faqs')->where(compact('question', 'answer'))->update(['is_published' => false]);
        }
    }
};
