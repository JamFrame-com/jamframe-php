# Changelog

## 0.1.11

- Images as AVIF: `'format' => 'avif'` makes the smallest files at the same
  quality, for web pages. `signedUrls->create()` take it too. An AVIF can be at most
  20 megapixels, and social platforms don't take them.
- Videos as MOV and MKV: the same video as the MP4, for programs that ask for
  one of these files.
- Up to 50 sizes in one call: `response.sizes` takes 50 sizes instead of 10, and
  a call makes at most 50 pages in all (pages × sizes). `size` in `outputs`
  says which size a file in the render log was made at.

## 0.1.10

- PDFs for a print shop: `response.pdf` takes `outlineText`, which draws the
  text as shapes, so that the file has no fonts.

## 0.1.9

- Templates: `designs->duplicate()` copies one of your templates or a library
  template, `designs->update()` renames it or moves it to another folder, and
  `designs->delete()` deletes it for good.
- Brand library: `$client->assets` lists, uploads (a file or a public URL),
  changes and deletes your logos, pictures, videos, audio and fonts, and
  `assets->createColor()` adds a named color. `BrandAsset` has `hex` for
  colors, and `family`, `weight` and `style` for fonts.
- Social posts: `social->posts->update()` changes a scheduled post or a draft:
  its time, caption, accounts or picture. `scheduledAt` can be `null` there,
  which takes the time off: a scheduled post then goes out now.
- PDFs for a print shop: `response.pdf` takes `bleed` (such as `'3mm'`) and
  `cropMarks`.
- Styled words: a text value can have HTML tags (`Save <b>50%</b> today`), or
  `**words**` on a layer with styled words. It comes from the API; documented
  in the README.

## 0.1.8

- Folders: `designs->list()` and `designs->iterate()` take `folder`, the name
  (ignoring case) or id of a folder on the app's Templates page, and return
  only the templates in it. It works with your own templates, not with
  `'source' => 'library'`. A folder that doesn't exist is a
  `NotFoundException`, whose message names your folders.
- A template's `folder` (`DesignFolder`: `id`, `name`) is the folder it is in,
  or `null`. `designs->list()`, `iterate()` and `get()` have it; webhook events
  leave it out.

## 0.1.7

- Facebook first comment: `options['facebook']['firstComment']`
  (`FacebookPostOptions`, up to 1,250 characters) is posted as the Page's
  comment right after the post. It works only for Pages whose account has
  `firstComment` `true`. If it can't be posted, the post still goes out, with a
  warning.
- A social account's `firstComment`: whether posts to the account can have a
  first comment. Always `true` for LinkedIn; for a Facebook Page, `true` when it
  was connected with permission to comment.
- Long text: `warnings` also says when a value is too long for its text box,
  and about how many characters fit. `shrinkToFit` text that would still be cut
  off now goes below `minFontSize`, down to 12 px. Both come from the API;
  documented in the README.

## 0.1.6

- Threads: `SocialPlatform` has `threads` (a Threads profile), with its
  options (`ThreadsPostOptions`: `altText`, `replyControl`, `topicTag`,
  `aiGenerated`) and its own caption in `captions['threads']`.
- Repeating groups: a template parameter's `repeat` is `true` for a repeating
  group, listed as a `table` parameter whose `columns` are its fields. Its key
  takes a list of items, an array per item keyed by field.
- `photo.autoCrop` (any image key): `true` crops this render's picture around
  its faces and main subject. Documented in the README and `Modifications`.

## 0.1.5

- Posting credits: a post target's `credits` is what that account's post
  spent (`null` before it goes out, or when a failed or canceled post gave
  them back), and `SocialTargetIssues`' `credits` is what it will spend.

## 0.1.4

- `TemplateParameter` has the type `voiceover`: a video template's voiceover
  script, which each render fills with its values. `voiceover` replaces the
  script for one render (`null`: no voice); `voiceover.voice` and
  `voiceover.speed` change the voice and its speed.

## 0.1.3

- Tables: a modification value can be a list of rows for a table key
  (`TableRow`: an array keyed by column, with `_row` and `_indent`, or the
  cells in column order). A table's key also takes text, one row per line.
- `TemplateParameter` has the type `table`, with `columns` (`TableColumnInfo`:
  key, title, and `image` or `qr` for picture and QR code columns) and the
  sample `rows`.

## 0.1.2

New API feature: save renders to your own storage.

- `response.storage` (`['connection' => …, 'folder' => …]`) also saves the
  files to an S3 or R2 bucket, an Azure Blob Storage container or a Google
  Drive folder. `folder` is optional. It works with every response type,
  with `sizes`, with render jobs and with `renderFile()`.
- The answer's `storage` says what was saved and where: the connection, the
  provider, `succeeded` or `failed`, and each file's path and link. A failed
  upload never fails the render. You get `status` `failed`, the reason in
  `error`, and a warning. With `renderFile()`, you get only the warning in
  `warnings`.
- `storageConnections->list()` and `storageConnections->get($id)` read your
  storage connections (`GET /storage-connections`), so you can find their
  ids. You add connections on the app's Storage page. The API never returns
  their secrets.
- Types: `StorageOptions`, `StorageResult`, `StorageResultFile`,
  `StorageProvider`, `StorageConnection` and `StorageGoogleAccount`.

## 0.1.1

New API features: WebM and GIF videos, more video options, files as the
answer, PDF details and tools for render jobs.

- `renderFile()` returns the file itself (`response.type: "file"`), not a
  link. You get a `RenderFile`: the bytes in `content`, plus `contentType`,
  `fileName`, `renderId`, `credits`, `pages`, `durationMs`, `aiCredits` and
  `warnings` from the answer's headers.
- `renderJobs->list()` and `renderJobs->iterate()` list your render jobs,
  newest first, with a `status` filter.
- `renderJobs->cancel()` cancels a job that hasn't started yet. Nothing is
  charged.
- `tag`: send your own text with a render job (an order id, say). It comes
  back as the job's `tag`, in the job list and in its webhooks.
- Waiting for a job (`renderJobs->wait()`, `renderAndWait()`, and `render()`
  when it gets a job) now keeps polling only while the job is `queued` or
  `running`. A canceled job throws the new `RenderJobCanceledException`. A
  status this version doesn't know throws an `SdkException` that names it,
  instead of polling until the timeout.
- Videos: the formats `webm` and `gif`; the options `frameRate`, `length`,
  `from`, `to` and `splitPages`; `quality` for videos too; `durations` in
  the answer (with `splitPages`).
- `response.transition`: one transition between every page of a video, or
  `none` for cuts.
- Subtitles: cue `words` for word timing, and automatic subtitles
  (`'subtitles' => 'auto'`).
- `response.name` names the files. The answer's `name` is the cleaned name.
- `response.pdf`: the PDF's title, author, subject and keywords, and `dpi`
  for the paper size.
- `lang` works on its own now (the design's language). `translateNote` tells
  the translation what the design is about.
- Types: the job status `canceled`, the callback event `render.canceled`,
  the job's `tag` and every new field above.
- `render()` refuses `response.type: "file"` before sending anything: use
  `renderFile()`.

## 0.1.0

The first release, with the same features as the Node.js and Python SDKs.

- Render templates to PNG, JPEG, WebP, PDF and MP4: carousels, Smart Resize
  (one size or several), translation, link lifetimes (`expiresIn`), and the
  experimental PDF options `cmyk` and `compress`.
- Render jobs: `renderAsync`, `renderAndWait`, `renderJobs->get` and `wait`.
- Templates: list, search and get your own and the template library's;
  design new ones with AI (`designs->generate`, `generateAsync`, `designJobs`).
- The render log (`renders->list`, `iterate`, `get`) and deleting a render's
  stored files now (`renders->deleteFiles`).
- Signed render URLs and key rotation.
- Social accounts, posts (now, scheduled or as drafts; cancel and retry) and
  analytics (overview, daily, insights).
- Workflows: list, get, create, update, delete, run (and wait), runs, cancel,
  a new incoming webhook URL.
- AI tools: background removal and transcription (a URL or a file upload),
  AI status.
- Webhook subscriptions, and `Webhook::verifySignature` / `constructEvent`
  for incoming deliveries.
- Typed exceptions for every API error, retries (429 always; 5xx and network
  errors only for idempotent calls), PHPStan array shapes for every request
  and answer.
- PHP 8.1 or later. No dependencies beyond the curl and json extensions.
