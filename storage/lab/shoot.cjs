// Visual QA helper: node storage/lab/shoot.cjs <url> <out.png> [width] [height] [dpr] [options-json]
// options: { wait: ms, full: bool, scroll: px, eval: "js", reducedMotion: bool, waitFor: "js expr" }
const puppeteer = require('/home/yamin/.nvm/versions/node/v20.19.6/lib/node_modules/puppeteer');

(async () => {
    const [url, out, width = '1440', height = '900', dpr = '1', raw = '{}'] = process.argv.slice(2);
    const options = JSON.parse(raw);
    const browser = await puppeteer.launch({
        headless: true,
        args: ['--no-sandbox', '--enable-webgl', '--ignore-gpu-blocklist', '--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--hide-scrollbars'],
    });
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', (error) => errors.push('pageerror: ' + error.message));
        page.on('console', (message) => {
            if (['error', 'warning'].includes(message.type())) errors.push(message.type() + ': ' + message.text());
        });
        await page.setViewport({ width: Number(width), height: Number(height), deviceScaleFactor: Number(dpr), isMobile: Number(width) < 700, hasTouch: Number(width) < 700 });
        if (options.reducedMotion) await page.emulateMediaFeatures([{ name: 'prefers-reduced-motion', value: 'reduce' }]);
        await page.goto(url, { waitUntil: 'networkidle0', timeout: 60000 });
        await page.addStyleTag({ content: '.phpdebugbar, .phpdebugbar-openhandler, .phpdebugbar-openhandler-overlay { display: none !important; }' });
        if (options.scroll) {
            await page.evaluate((y) => window.scrollTo({ top: y, behavior: 'instant' }), options.scroll);
        }
        if (options.scrollTo) {
            await page.evaluate((selector) => document.querySelector(selector)?.scrollIntoView({ block: 'start', behavior: 'instant' }), options.scrollTo);
        }
        if (options.eval) await page.evaluate(options.eval);
        if (options.waitFor) await page.waitForFunction(options.waitFor, { timeout: 30000 }).catch(() => errors.push('waitFor timed out'));
        await new Promise((resolve) => setTimeout(resolve, options.wait ?? 1200));
        if (options.steps) {
            // steps: [{ to: "selector" | number, offset: px, wait: ms, hover: "selector" }]
            let n = 0;
            for (const step of options.steps) {
                await page.evaluate(({ to, offset }) => {
                    const y = typeof to === 'number' ? to : (document.querySelector(to)?.getBoundingClientRect().top ?? 0) + window.scrollY;
                    window.scrollTo({ top: Math.max(0, y + (offset || 0)), behavior: 'instant' });
                }, step);
                if (step.hover) await page.hover(step.hover).catch(() => errors.push('hover failed ' + step.hover));
                await new Promise((resolve) => setTimeout(resolve, step.wait ?? 900));
                const file = out.replace(/\.png$/, `-${String(++n).padStart(2, '0')}.png`);
                await page.screenshot({ path: file });
            }
        } else {
            await page.screenshot({ path: out, fullPage: !!options.full, captureBeyondViewport: !!options.full });
        }
        if (options.report) {
            const report = await page.evaluate(options.report);
            console.log(JSON.stringify(report, null, 1));
        }
        if (errors.length) console.log(errors.join('\n'));
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
