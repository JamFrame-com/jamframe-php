# jamframe/jamframe (PHP)

The PHP client for the [JamFrame](https://jamframe.com) API: render your
templates to images, carousels, PDFs and videos, design new templates
with AI, run workflows, post to social accounts and read their analytics,
and verify webhooks.

- PHP 8.1 or later.
- No dependencies: PHP's own curl and json extensions. Nothing to clash with
  other plugins or packages (WordPress, Laravel, Symfony or plain PHP).
- A method for every API-key endpoint, generators for paging, typed
  exceptions, and PHPStan / Psalm array shapes for every request and answer.
- Retries 429s (honouring `Retry-After`) on every call, and 5xx answers and
  network errors on idempotent calls only.

API reference: [app.jamframe.com/docs/api](https://app.jamframe.com/docs/api)
(the OpenAPI spec is [app.jamframe.com/openapi.yaml](https://app.jamframe.com/openapi.yaml)).
The [Node.js](https://github.com/JamFrame-com/jamframe-node) and
[Python](https://github.com/JamFrame-com/jamframe-python) SDKs have the same surface.

## Install

```sh
composer require jamframe/jamframe
```

## Quick start

Create an API key in the app under **Developers → API Keys** (`jf_live_…`).

```php
use JamFrame\Client;

$client = new Client(apiKey: getenv('JAMFRAME_API_KEY') ?: null);
// or: new Client() reads JAMFRAME_API_KEY (and JAMFRAME_BASE_URL)

$out = $client->render([
    'templateId' => 'clx8m2k3p0001abcd1234efgh',
    'modifications' => ['title' => 'Summer sale ends Sunday', 'title.color' => '#FF4D4F'],
    'response' => ['format' => 'png', 'scale' => 2],
]);
echo $out['data']['content'], ' ', $out['data']['credits'];
print_r($out['warnings']);
```

Every method takes and returns plain arrays with the API's camelCase keys,
exactly as the API reference shows them.

| Option | Default | |
| --- | --- | --- |
| `apiKey` | `JAMFRAME_API_KEY` | Required. |
| `baseUrl` | `JAMFRAME_BASE_URL`, then `https://api.jamframe.com` | The API's origin or its root (`…/v1`); both work, and so does the older `https://app.jamframe.com/api/v1`. |
| `timeout` | `120` | Seconds per request. A synchronous MP4 render can take 90 s. |
| `maxRetries` | `2` | See [Retries](#retries). |
| `maxRetryDelay` | `60` | Seconds. A longer `Retry-After` isn't waited for. |
| `userAgent` | | Prepended to the `User-Agent`, e.g. `my-app/1.2`. |
| `defaultHeaders` | `[]` | Sent with every request. |
| `transport` | `CurlTransport` | Your own `JamFrame\Http\Transport` (or `new CurlTransport([CURLOPT_PROXY => …])`). |

Every method takes a `JamFrame\RequestOptions` as its last argument:
`new RequestOptions(timeout: 30, maxRetries: 0)`.

## Templates

```php
// Your workspace's templates, newest first (one page).
$page = $client->designs->list(['limit' => 50]);
$page['designs'];    // [['id' => …, 'name' => …, 'pages' => 1, 'animated' => false, …], …]
$page['pagination']; // ['nextCursor' => '…', 'hasMore' => true]

// Every template, page after page.
foreach ($client->designs->iterate() as $design) {
    echo $design['name'], "\n";
}

// The template library (ready-made templates any workspace can render),
// searched by name (ignoring case). 'animated' means a video template: render it as mp4.
foreach ($client->designs->iterate(['source' => 'library', 'q' => 'reel']) as $preset) {
    echo $preset['id'], ' ', $preset['name'], $preset['animated'] ? ' (video)' : '', "\n";
}

// One folder of the app's Templates page, by its name (ignoring case) or id. Your own templates only.
foreach ($client->designs->iterate(['folder' => 'Sunny Bakery']) as $design) {
    echo $design['name'], ' in ', $design['folder']['name'] ?? 'no folder', "\n";
}

// What a template takes: parameters (keys for 'modifications'), page count, saved sizes.
$design = $client->designs->get('clx8m2k3p0002abcd1234efgh');
$design['parameters']; // [['key' => 'title', 'type' => 'text', 'pages' => [1, 2, 3], 'example' => '…'], …]
$design['sizes'];      // [['id' => 'story', 'name' => 'Story / Reel', 'width' => 1080, 'height' => 1920]]
```

### Copy, rename, move and delete

```php
// A copy to work with, of your own template or of one from the library.
$copy = $client->designs->duplicate($templateId, ['name' => 'Spring menu', 'folder' => 'Sunny Bakery']);
// Without a name, the copy of "Poster" is "Poster (copy)", in the same folder.
$client->designs->duplicate($templateId);

$client->designs->update($copy['id'], ['name' => 'Summer menu']); // the folder stays
$client->designs->update($copy['id'], ['folder' => null]);        // out of its folder

// For good: there is no undo. Workflows and scheduled posts that use it fail from then on.
$client->designs->delete($copy['id']);
```

A folder is one of the app's Templates page, by its name (ignoring case) or
id. One that doesn't exist is a `NotFoundException`, whose message names yours.

### Design a template with AI

```php
// Waits for the design (usually 10–40 s); 10 to 30 AI credits, refunded if it fails.
$job = $client->designs->generate([
    'prompt' => 'Announce our summer sale, 30% off everything this weekend. Bold and playful.',
    'size' => 'instagram-portrait', // or 'linkedin-carousel' with 'pages' => 5, or '1200x630'
    // 'brand' => false, or ['colors' => ['#0b1f4d', '#ff6b5b'], 'fonts' => ['Poppins']]; default: your brand library
]);
$job['design']['id'];         // render it like any other template
$job['design']['parameters']; // [['key' => 'title', …], ['key' => 'photo', …]]
$job['design']['editorUrl'];  // open it in the editor

// Or start it and come back later (pass 'webhookUrl' to be called when it ends).
$started = $client->designs->generateAsync(['prompt' => 'A teaser video for our app launch', 'video' => true]);
$done = $client->designJobs->wait($started['jobId']);
```

A failed generation throws `DesignJobFailedException` (`->errorCode`,
`->getMessage()`, `->job`).

## Brand library

Your logos, pictures, videos, audio, fonts and colors, as the editor shows
them. These calls use no credits.

```php
// Add a file from your disk, or from a public URL.
$logo = $client->assets->upload(['file' => '/path/to/logo.png', 'name' => 'Logo on white', 'tags' => ['logo', 'acme.com']]);
$font = $client->assets->upload(['url' => 'https://example.com/brand/Acme-Bold.woff2', 'kind' => 'font']);
$client->assets->createColor(['hex' => '#e11d48', 'name' => 'Brand red', 'tags' => ['acme.com']]);

// An asset's 'url' fills an image, video or audio parameter; a font's 'family' works with '.fontFamily'.
$client->render(['templateId' => $templateId, 'modifications' => ['logo' => $logo['url'], 'title.fontFamily' => $font['family']]]);

// Find them by kind, tag or text.
foreach ($client->assets->iterate(['kind' => 'image', 'tag' => 'logo']) as $asset) {
    echo $asset['name'], ' ', $asset['url'], "\n";
}

$client->assets->update($logo['id'], ['tags' => ['logo', 'spring-2027']]); // replaces the whole list
$client->assets->delete($logo['id']); // for good: templates that use it show an empty place
```

Images can be up to 10 MB (SVG 5 MB), videos 100 MB and 5 minutes, audio
30 MB and fonts 2 MB. A workspace can upload 120 files per 10 minutes.
`file` takes the same values as in [AI tools](#ai-tools).

## Rendering

Modification keys: `title` sets every layer with that key and every
`{{title}}` placeholder; `page2@title` only on page 2; `title.color` (also
`.fontSize`, `.hidden`, `.fill`, `.opacity`, …) overrides a style; `audio`,
`audio.volume`, `subtitles` and `subtitles.style.<field>` change a video's
sound and subtitles; `voiceover`, `voiceover.voice` and `voiceover.speed`
change what its voiceover says and how; `photo.autoCrop` (`true`) crops this
render's picture around its faces and main subject (free). Keys that match
nothing come back in `warnings`.

Text can have some of its words in another style, with HTML tags: `<b>`,
`<i>`, `<u>`, `<s>`, and `<span style="…">` for a color, font or size. On a
layer that already has styled words in the template, `**words**` gives them
that style:

```php
$client->render(['templateId' => $templateId, 'modifications' => ['headline' => 'Save <b>50%</b> <span style="color: #e11d48">today</span>']]);
$client->render(['templateId' => $templateId, 'modifications' => ['headline' => 'Save **50%** today']]);
```

A value too long for its text box is also in `warnings`, with about how many
characters fit. With `title.shrinkToFit` (`true`) the text shrinks to its
`title.minFontSize`, and below that, down to 12 px, if it would still be cut
off.

```php
// A carousel: one URL per page.
$carousel = $client->render([
    'templateId' => 'clx8m2k3p0002abcd1234efgh',
    'modifications' => ['title' => '5 ways to brew better coffee', 'page2@title' => '1. Grind just before brewing'],
    'response' => ['format' => 'jpeg', 'quality' => 90],
]);
$carousel['data']['content']; // ['https://…-p1.jpg', 'https://…-p2.jpg', 'https://…-p3.jpg']

// A library template by its slug, as a PDF of pages 1 and 2, with links that work for an hour.
$client->render(['templateId' => 'tool-quote-card-paper', 'response' => ['format' => 'pdf', 'includePages' => [1, 2]], 'expiresIn' => 3600]);

// Smart Resize: one size …
$client->render(['templateId' => $templateId, 'response' => ['format' => 'png', 'size' => 'story']]);
// … or up to 50 in one call ('content' is one entry per size; a template with 5 pages takes 10 sizes).
$sized = $client->render(['templateId' => $templateId, 'response' => ['format' => 'png', 'sizes' => ['original', 'story', '1200x630']]]);
$sized['data']['content']; // [['size' => 'original', 'width' => …, 'height' => …, 'url' => …], ['size' => 'story', …], …]
$sized['data']['urls'];    // every file's link in one list

// AVIF: the smallest images, for web pages (social platforms don't take them).
$client->render(['templateId' => $templateId, 'response' => ['format' => 'avif']]);

// Translate every text layer with AI (AI credits; cached per text and language).
// 'translateNote' says what the design is about, so the right words are picked.
$client->render(['templateId' => $templateId, 'translate' => true, 'lang' => 'es', 'translateNote' => 'real estate listing', 'ai' => ['onError' => 'fallback']]);
// 'lang' alone is free and changes no text: it sets the design's language
// (Turkish uppercase, line breaks in Chinese and Japanese).
$client->render(['templateId' => $templateId, 'lang' => 'tr']);

// Name the files: the links end in 'Invoice-1042.pdf' and a download keeps it.
// 'pdf' sets the details PDF readers show.
$client->render(['templateId' => $templateId, 'response' => [
    'format' => 'pdf',
    'name' => 'Invoice 1042',
    'pdf' => ['title' => 'Invoice 1042', 'author' => 'Acme Ltd', 'keywords' => ['invoice', 'acme']],
]]);

// Any content shape, flattened to a list of URLs.
Client::fileUrls($sized['data']['content']);
```

Credits: 1 per image or PDF page (per size with `sizes`), 1 per second of
video, charged only when the render succeeds. File links work for
`expiresIn` seconds (5 minutes by default, at most 7 days; `data.expiresAt`
says until when).

`response.pdf.dpi` sets a PDF's paper size: how many of the design's pixels
make one inch (96 by default). A 2480×3508 design with `'dpi' => 300`
prints as A4. For a print shop, add bleed past the cut on every side, and
marks that show where to cut:

```php
$client->render(['templateId' => $templateId, 'response' => ['format' => 'pdf', 'pdf' => ['dpi' => 300, 'bleed' => '3mm', 'cropMarks' => true]]]);
```

If it wants no fonts in the file, add `'outlineText' => true`: the text is
drawn as shapes, and can't be selected or searched any more.

**Experimental, PDF only:** `response.cmyk` (`true`, or `['profile' => 'gracol2013']`)
converts the colours to CMYK for print, and `response.compress` (`true`, or
`['preset' => 'printer']`) makes the file smaller. Their options and output
may still change.

An empty PHP array is sent as a JSON object (`{}`) under keys that hold
objects (`modifications`, `response`, `options`, …) and as a list (`[]`)
elsewhere. Pass `new \stdClass()` to force an object anywhere.

### Tables

A table's key takes its rows: a list of arrays keyed by column, or text with
one row per line and cells split by `|`. `$client->designs->get($id)` lists a
table as a parameter of type `table`, with its `columns` and sample `rows`. A
table can add pages for long lists, and its columns can work values out with
formulas, like the library invoices' amounts from `qty * rate`.

```php
// A library invoice: the items go into its table; it adds pages when they don't fit.
$client->render([
    'templateId' => 'doc-invoice',
    'modifications' => [
        'client' => 'Corner Café',
        'currency' => 'EUR',
        'items' => [
            ['description' => 'Menu board redesign', 'qty' => 1, 'rate' => 450],
            ['_row' => 'group', 'description' => 'Photos'],
            ['description' => 'Retouching', '_indent' => 1, 'qty' => 30, 'rate' => 8],
        ],
        'total' => '€690.00',
    ],
    'response' => ['format' => 'pdf'],
]);
```

`'_row' => 'group'` makes a heading across the table, `'_row' => 'subtotal'` a
bold row with a line above, and `'_indent'` (1 to 3) moves a row in. At most
500 rows.

A repeating group (a product card, a team member, an address label) draws its
layers once per item. Its key takes the items like a table's key takes rows,
an array per item keyed by field (`{{ row.name }}` in the group's texts).
`$client->designs->get($id)` lists it as a `table` parameter with
`'repeat' => true`.

```php
$client->render([
    'templateId' => $templateId,
    'modifications' => [
        'products' => [
            ['name' => 'Boston fern', 'price' => 12, 'photo' => 'https://example.com/fern.jpg'],
            ['name' => 'Snake plant', 'price' => 18, 'photo' => 'https://example.com/snake.jpg'],
        ],
        'photo.autoCrop' => true,
    ],
]);
```

### The file itself

```php
// The PDF's bytes in the answer, not a link. Nothing is stored.
$file = $client->renderFile([
    'templateId' => $templateId,
    'response' => ['format' => 'pdf', 'name' => 'invoice-1042'],
]);
file_put_contents($file->fileName ?? 'invoice.pdf', $file->content);
$file->contentType; // 'application/pdf'
$file->credits;     // also renderId, pages, durationMs, aiCredits (null without AI) and warnings

// Or send it straight to the browser.
header('Content-Type: ' . $file->contentType);
echo $file->content;
```

`renderFile()` takes the same options as `render()` and returns a
`RenderFile`. It is for one file: a PDF, or an image of one page (pick it
with `includePages`). Videos, `sizes`, `webhookUrl`, `tag`, `expiresIn` and
image renders that make several files are a `BadRequestException`. Errors
and retries are the same as for `render()`.

### Videos and render jobs

```php
// Simplest: render() waits. The API answers an MP4 within 90 s, or hands
// back a job, which render() then polls (up to waitTimeout seconds).
$video = $client->render(
    ['templateId' => $templateId, 'modifications' => ['audio' => 'https://example.com/upbeat.mp3', 'audio.volume' => 0.6], 'response' => ['format' => 'mp4']],
    waitTimeout: 600,
    onProgress: function (array $job): void {
        echo $job['progress'], "\n";
    },
);
$video['data']['content'];  // the MP4 URL
$video['data']['duration']; // seconds

// A WebM fitted to 15 seconds, with the same transition between every page.
$client->render(['templateId' => $templateId, 'response' => [
    'format' => 'webm',
    'length' => 15,
    'transition' => ['type' => 'flip', 'duration' => 0.8],
]]);

// Queue it and get the job id at once …
$accepted = $client->renderAsync([
    'templateId' => $templateId,
    'response' => ['format' => 'mp4', 'subtitles' => 'vtt'],
    'webhookUrl' => 'https://hooks.example.com/render-done', // optional callback when it ends
    'tag' => 'order-1042', // optional: your own text, given back with the job
]);

// … poll it yourself …
$job = $client->renderJobs->get($accepted['jobId']);

// … or wait for it (polls after 1 s, then 1.5× longer each time, at most 5 s apart).
$done = $client->renderJobs->wait($accepted['jobId'], timeout: 600);
$done['result']['content'];

// Queue and wait in one call.
$finished = $client->renderAndWait(['templateId' => $templateId, 'response' => ['format' => 'png']]);
```

Video formats: `mp4`, `mov` and `mkv` (the same video in another kind of
file), `webm` (smaller files for the web) and `gif` (no sound). Video options, all optional: `frameRate` (1–30), `quality`
(1–100), `length` (seconds: the pages are stretched or shortened to fit),
`from` and `to` (render only that part), `splitPages` (one video per page:
`content` is then a list and `durations` each video's length) and
`transition` (one transition between every page, or `'none'` for cuts).
`'subtitles' => 'auto'` in `modifications` makes the subtitles from the
video's sound (AI credits: 1 per minute). A template's voiceover script says
each render's values (`{{price}}`); `'voiceover.voice' => 'Puck'` changes the
voice, and `'voiceover'` sends new words, a paragraph per page.

A failed job throws `RenderJobFailedException` (`->errorCode`,
`->getMessage()`, `->job`; it cost nothing). A canceled job throws
`RenderJobCanceledException` (`->job`). Waiting stops on any status other
than `queued` or `running`: a status this version doesn't know throws an
`SdkException` that names it. Waiting longer than `timeout` throws
`WaitTimeoutException` (`->jobId`, `->lastJob`); the job keeps running and
can be waited on again.

The `webhookUrl` callback gets `render.completed`, `render.failed` or
`render.canceled`. It is not signed: treat it as a hint and fetch the job
with your key, or subscribe to the signed `render.completed` and
`render.failed` events instead (see [Webhooks](#webhooks)).

#### Tag a job

`tag` is your own text (up to 1,024 characters), such as an order id. Send
it with a render job: `renderAsync()`, `renderAndWait()` or a video. It
comes back as the job's `tag` (or `null`), in the job list, in `webhookUrl`
callbacks and in `render.*` webhook events. A synchronous image or PDF
render with a `tag` is a `BadRequestException`.

#### List and cancel jobs

```php
// Your render jobs, newest first: one page …
$page = $client->renderJobs->list(['status' => 'queued', 'limit' => 20]);
$page['jobs'];       // [['id' => …, 'status' => 'queued', 'tag' => 'order-1042', …], …]
$page['pagination']; // ['nextCursor' => '…', 'hasMore' => true]

// … or all of them.
foreach ($client->renderJobs->iterate(['status' => 'failed']) as $job) {
    echo $job['id'], ' ', $job['tag'] ?? '', "\n";
}

// Cancel a job that hasn't started yet. Nothing is charged.
$canceled = $client->renderJobs->cancel($accepted['jobId']);
$canceled['status']; // 'canceled'
```

The `status` filter takes `queued`, `running`, `succeeded`, `failed` or
`canceled`. Only a `queued` job can be canceled: one that already started
or ended is a `ConflictException`.

### Save to your own storage

`response.storage` also saves the files to your own S3 or R2 bucket, Azure
Blob Storage container or Google Drive folder. Add the connection once on
the app's **Storage** page, then name it in a render. The files still get
their usual links.

```php
$out = $client->render([
    'templateId' => $templateId,
    'response' => [
        'format' => 'pdf',
        'name' => 'Invoice 1042',
        'storage' => ['connection' => 'sc4f1d0c3a9b2e7f6a1c5d8e09', 'folder' => 'invoices/2026'],
    ],
]);
$out['data']['storage'];
// ['connection' => 'sc4f…', 'provider' => 's3', 'status' => 'succeeded',
//  'files' => [['path' => 'invoices/2026/Invoice-1042.pdf', 'url' => 'https://…']]]

// Find the connection ids (the API never returns their secrets).
foreach ($client->storageConnections->list() as $connection) {
    echo $connection['id'], ' ', $connection['name'], ' ', $connection['provider'], "\n";
}
$connection = $client->storageConnections->get('sc4f1d0c3a9b2e7f6a1c5d8e09');
```

Without `folder`, files go to the connection's own folder (`''` is the top
of the bucket). It works with every response type, with `sizes`, with
render jobs (`$job['result']['storage']`) and with `renderFile()`. An
unknown connection is a `BadRequestException` before anything renders. A
failed upload never fails the render: `storage['status']` is `'failed'`,
`storage['error']` says why, and `warnings` has a line about it (with
`renderFile()`, only the warning).

## Render log

```php
$page = $client->renders->list(['status' => 'failed', 'designId' => $templateId, 'limit' => 20]);
$page['totals']['creditsRemaining']; // this period, null when unlimited
foreach ($client->renders->iterate() as $render) {
    echo $render['id'], "\n";
}

// One render by id (the 'renderId' of a render, or of a job's 'result').
$render = $client->renders->get($out['data']['renderId']);
$render['status'];        // 'succeeded'
$render['outputs'];       // [['url' => …, 'page' => 1, 'expiresAt' => …], …]
$render['filesExpireAt']; // when the files are deleted (Data retention, 90 days by default)

// Delete the files now. The render stays in the log, with 'filesDeleted' => true.
$client->renders->deleteFiles($render['id']);
```

## Signed URLs

```php
$signed = $client->signedUrls->create([
    'templateId' => $templateId,
    'modifications' => ['title' => 'How we cut render times in half'],
    'response' => ['format' => 'png'],
    'expiresIn' => 30 * 24 * 3600,
]);
$signed['data']['url']; // https://api.jamframe.com/r/s/….png: renders when opened, cached afterwards

$client->signedUrls->rotateKey(); // every signed URL made so far stops working
```

## Workflows

Workflows render a template for each row of a Google Sheet, a CSV or XLSX
file, an Airtable table, a Notion database or a webhook, and deliver the
files. Build them in the app (or with `workflows->create()`), then run them
from code.

```php
$workflows = $client->workflows->list();

// Run one and wait for it to end; each row costs render credits.
$run = $client->workflows->runAndWait($workflows[0]['id'], ['maxRows' => 2]); // a test run
$run['status']; // 'succeeded', 'partial', 'failed' or 'canceled' (check it: a failed run doesn't throw)
array_column($run['rows'], 'urls'); // each row's files

// A webhook-payload source: send the rows yourself.
$client->workflows->run($workflowId, ['payload' => [['Quote' => 'Stay curious', 'Author' => 'Ada']]]);

foreach ($client->workflows->runs->iterate($workflowId) as $r) {
    echo $r['id'], ' ', $r['status'], "\n";
}
$client->workflows->runs->cancel($workflowId, $runId);
$client->workflows->update($workflowId, ['status' => 'active']); // turns on its schedule or trigger
```

## Social posts

Accounts are connected in the app, which shows the networks you can
connect. Each account a post goes to spends posting credits, a monthly pool
apart from render credits (`targets[].credits` says what each spent); a
template render costs the usual render credits.

```php
$accounts = $client->social->accounts->list();
$linkedin = array_values(array_filter($accounts, fn ($a) => $a['platform'] === 'linkedin' && $a['status'] === 'active'))[0];

$created = $client->social->posts->create([
    'templateId' => $templateId,
    'modifications' => ['title' => 'Spring sale'],
    'response' => ['format' => 'jpeg'],
    'accounts' => [$linkedin['id']],
    'caption' => 'Spring sale starts today #sale',
    'scheduledAt' => '2026-11-10T09:00',
    'timezone' => 'Europe/Paris',
    // 'options' => ['pinterest' => ['boardId' => …, 'link' => …], 'threads' => ['replyControl' => 'followers_only'], 'tiktok' => ['draft' => true], 'buffer' => ['mode' => 'next']],
]);
$post = $created['post'];

$latest = $client->social->posts->get($post['id']);
foreach ($latest['targets'] as $target) {
    echo $target['platform'], ' ', $target['status'], ' ', $target['permalink'] ?? '', "\n";
}

// Change a scheduled post or a draft: what you leave out stays. 'scheduledAt' => null posts it now.
$client->social->posts->update($post['id'], ['scheduledAt' => '2026-11-12T09:00', 'timezone' => 'Europe/Paris']);

$client->social->posts->cancel($post['id']);
$client->social->posts->retry($post['id']); // or retry($post['id'], $targetId) for one account
foreach ($client->social->posts->iterate(['status' => 'attention']) as $p) {
    echo $p['id'], "\n";
}
```

A first comment goes up right after the post, for example with a link. LinkedIn
accounts can always have one. A Facebook Page can only when its account's
`firstComment` is `true` (it was connected with permission to comment), so
check that first:

```php
$pages = array_values(array_filter($accounts, fn ($a) => $a['platform'] === 'facebook' && ($a['firstComment'] ?? false)));
if ($pages !== []) {
    $client->social->posts->create([
        'renderId' => $renderId,
        'accounts' => [$pages[0]['id']],
        'caption' => 'Spring sale starts today',
        'options' => ['facebook' => ['firstComment' => 'Shop the sale: https://example.com/sale']], // or linkedin, linkedin_page
    ]);
}
```

If the comment can't be posted, the post still goes out, with a warning in
`targets[].warnings`.

If any account can't take the post, nothing is created and a
`BadRequestException` lists every problem in `->detail['targets']`.

### Analytics

```php
$range = ['from' => '2026-10-01', 'to' => '2026-10-31', 'platform' => ['instagram', 'linkedin']];
$overview = $client->social->analytics->overview($range);
$overview['totals']['impressions'];
$overview['change']['engagement']; // change in % from the period before
$daily = $client->social->analytics->daily($range)['days'];
$insights = $client->social->analytics->insights($range);
$insights['bestTimes']['bestWeekday']['name'] ?? null;
$insights['bestTimes']['bestHour'];
```

A metric is `null` when the platforms in scope don't report it.

## AI tools

```php
use JamFrame\Upload;

// Cut the subject out of a picture (a URL or a file); a transparent PNG in your brand library. 1 AI credit.
$cutout = $client->ai->removeBackground(['file' => '/path/to/product.jpg']);
$client->render(['templateId' => $templateId, 'modifications' => ['photo' => $cutout['url']]]);

// Subtitles from speech (a URL or a file, up to 100 MB). 1 AI credit per minute of audio.
$subs = $client->ai->transcribe(['url' => 'https://example.com/voiceover.mp3', 'style' => 'short']);
$client->render(['templateId' => $templateId, 'modifications' => ['subtitles' => $subs['cues']], 'response' => ['format' => 'mp4']]);

// Whether AI is available, the prices and your AI credits this period. Free.
$credits = $client->ai->status()['credits'];
```

`file` takes a file path, an open stream (`fopen(…)`), or an `Upload`:
`Upload::fromString($bytes, 'product.png')` for bytes you already have.

## Webhooks

```php
$created = $client->webhooks->subscriptions->create([
    'url' => 'https://example.com/jamframe-webhook',
    'events' => ['render.completed', 'render.failed', 'social.post.published', 'workflow.run.completed'],
]);
// Store $created['signingSecret'] now: it is shown once. rotateSecret($id) issues a new one.
$id = $created['subscription']['id'];
$client->webhooks->subscriptions->test($id, 'render.completed');
$client->webhooks->subscriptions->delete($id);
```

Verify deliveries against the **raw** body (re-encoded JSON has different
bytes). In plain PHP:

```php
use JamFrame\Exception\WebhookSignatureException;
use JamFrame\Webhook;

$payload = file_get_contents('php://input');
try {
    $event = Webhook::constructEvent($payload, getallheaders(), getenv('JAMFRAME_WEBHOOK_SECRET'));
} catch (WebhookSignatureException $e) {
    http_response_code(400);
    exit;
}
// Deliveries are at-least-once: deduplicate on the X-Webhook-Delivery header.
switch ($event['type']) {
    case 'render.completed':
        error_log(json_encode($event['data']['result']['content'] ?? null));
        break;
    case 'social.post.published':
        error_log($event['data']['target']['permalink'] ?? '');
        break;
    case 'workflow.run.completed':
        error_log($event['data']['workflowName'] . ': ' . $event['data']['rowsSucceeded']);
        break;
}
http_response_code(204);
```

In Laravel: `Webhook::constructEvent($request->getContent(), $request->headers->all(), $secret)`.

`Webhook::verifySignature($payload, $headersOrSignature, $secret)` returns
a bool instead. Both take the header value or the request's headers
(`getallheaders()`, `$_SERVER`, or a framework's header array), a list of
secrets while you rotate, and a `tolerance` in seconds (default 300).
`Webhook::sign()` makes a signature for testing your endpoint.

## Errors

Every API error is an `ApiException` with `status` (also `getCode()`),
`errorCode` (the envelope's `error` field, e.g. `QUOTA_EXCEEDED`),
`getMessage()` (safe to show) and `detail`:

| Status | Class | Codes |
| --- | --- | --- |
| 400 | `BadRequestException` | `VALIDATION_ERROR`, `INVALID_REQUEST`, `WEBHOOK_URL_INVALID` |
| 401 | `AuthenticationException` | `MISSING_API_KEY`, `INVALID_API_KEY`, `EXPIRED_API_KEY` |
| 402 | `PaymentRequiredException` | `QUOTA_EXCEEDED`, `WORKSPACE_QUOTA_EXCEEDED`, `AI_CREDITS_EXCEEDED`, `PLAN_LIMIT_EXCEEDED`, `WEBHOOK_LIMIT_REACHED` |
| 403 | `PermissionDeniedException` | `ORG_ON_HOLD`, `ORG_SUSPENDED` |
| 404 | `NotFoundException` | `NOT_FOUND` |
| 409 | `ConflictException` | `CONFLICT` |
| 422 | `UnprocessableEntityException` | a media or subtitle URL that won't load; `AI_CONTENT_REFUSED`, `AI_BAD_REQUEST` (nothing charged) |
| 429 | `RateLimitException` | `RATE_LIMITED`, `AI_RATE_LIMITED`; `->retryAfter` in seconds |
| 5xx | `InternalServerException` | `INTERNAL`, `AI_BAD_OUTPUT`, `AI_UPSTREAM_ERROR`, `AI_UNAVAILABLE`, `VIDEO_UNAVAILABLE`, `AI_TIMEOUT` (an error body that isn't JSON gives `HTTP_<status>`) |

Others: `ApiConnectionException` (no answer), `ApiTimeoutException` (a
subclass: over `timeout`), `RenderJobFailedException`,
`RenderJobCanceledException`, `DesignJobFailedException`, `WaitTimeoutException`,
`WebhookSignatureException`. All are in `JamFrame\Exception` and extend
`SdkException`.

```php
use JamFrame\Exception\PaymentRequiredException;

try {
    $client->render(['templateId' => $templateId]);
} catch (PaymentRequiredException $e) {
    echo 'Out of credits: ', json_encode($e->detail);
}
```

## Retries

- **429** is retried on every call, renders included: the API's rate
  limiter answers before anything runs. The client waits `Retry-After` (or
  the envelope's `detail.retryAfter`); if that's longer than
  `maxRetryDelay` it throws the `RateLimitException` instead.
- **5xx, network errors and timeouts** are retried only for idempotent
  calls: `GET`, `DELETE`, `POST /auth`, `POST /signed-urls` (signing stores
  nothing), and workflow, template and brand library updates. Never for a
  render, an AI call, a social post or a change to one, a copy, an upload, a
  workflow run, a cancel or retry, a key rotation or a webhook
  change: a 502 may hide work that ran and was charged.
- Backoff: 0.5 s, 1 s, 2 s … capped at 8 s, with jitter (50–100 % of the
  delay). `maxRetries` (default 2) counts retries after the first attempt.

## Types

`src/Types.php` holds every request and answer as a PHPStan / Psalm array
shape (`RenderRequest`, `RenderResult`, `RenderJob`, `SocialPost`, …), so
PHPStan, Psalm and PhpStorm know the keys and the allowed values. Use one in
your own code:

```php
/** @phpstan-import-type RenderResult from \JamFrame\Types */
final class Thumbnails
{
    /** @param RenderResult $result */
    public function save(array $result): void { /* … */ }
}
```

## Anything else

`$client->request($method, $path, query: […], body: […])` sends any v1 call
with the same auth, errors and retries, for endpoints this version doesn't
wrap. It returns an `ApiResponse` (`status`, `data`, `headers`).

## Development

```sh
composer install
composer test       # PHPUnit: a scripted transport, a real curl test, the spec check
composer analyse    # PHPStan at its strictest level
composer validate --strict
```

`tests/SpecTest.php` checks the SDK against the API spec in
[`spec/openapi.yaml`](spec/openapi.yaml): every endpoint has a method (or is
skipped on purpose), and the shapes in `src/Types.php` have exactly the
spec's fields and enum values. `composer spec:update` downloads the live
spec; CI does that every Monday, so a new API feature shows up as a failing
check.

The live smoke test runs against a real API and is skipped unless
`JAMFRAME_SMOKE_API_KEY` is set (`JAMFRAME_SMOKE_BASE_URL` defaults to
`http://localhost:3100`). It spends 2 credits (two one-page PNG renders of a
library template), posts to a sandbox social account only if the workspace
has one, reads AI status, workflows and analytics, and creates and deletes a
webhook subscription:

```sh
JAMFRAME_SMOKE_API_KEY=jf_live_… JAMFRAME_SMOKE_BASE_URL=https://api.jamframe.com composer test:smoke
```

## Releasing

Packagist reads this repository: every git tag is a version.

1. Update `Client::VERSION` in `src/Client.php` and add the release to
   [CHANGELOG.md](CHANGELOG.md) (a test checks they match).
2. Commit, then tag the commit with the bare version (`0.1.1`) and push the tag.
3. [`release.yml`](.github/workflows/release.yml) checks that the tag
   matches `Client::VERSION`, runs the tests and makes the GitHub release.
   Packagist picks up the tag within a minute.

## License

[MIT](LICENSE)
