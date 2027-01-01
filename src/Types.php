<?php

declare(strict_types=1);

namespace JamFrame;

/**
 * Request and response shapes of the v1 API, as PHPStan / Psalm array shapes,
 * transcribed from the OpenAPI spec (spec/openapi.yaml; tests/SpecTest.php
 * checks them against it). Every method takes and returns plain PHP arrays
 * with the API's camelCase keys; these shapes give IDEs and static analysis
 * the keys and the allowed values. The API reference has the details.
 *
 * Import one in your own code with
 * `@phpstan-import-type RenderResult from \JamFrame\Types`.
 *
 * ---------------------------------------------------------------- common
 *
 * @phpstan-type ApiErrorCode 'MISSING_API_KEY'|'INVALID_API_KEY'|'EXPIRED_API_KEY'|'ORG_ON_HOLD'|'ORG_SUSPENDED'|'RATE_LIMITED'|'VALIDATION_ERROR'|'INVALID_REQUEST'|'BODY_TOO_LARGE'|'UNSUPPORTED_MEDIA_TYPE'|'NOT_FOUND'|'CONFLICT'|'QUOTA_EXCEEDED'|'WORKSPACE_QUOTA_EXCEEDED'|'PLAN_LIMIT_EXCEEDED'|'WEBHOOK_URL_INVALID'|'WEBHOOK_LIMIT_REACHED'|'VIDEO_UNAVAILABLE'|'AI_UNAVAILABLE'|'AI_CONTENT_REFUSED'|'AI_TIMEOUT'|'AI_RATE_LIMITED'|'AI_BAD_OUTPUT'|'AI_BAD_REQUEST'|'AI_UPSTREAM_ERROR'|'AI_CREDITS_EXCEEDED'|'INTERNAL'
 *
 * @phpstan-type ApiErrorBody array{
 *     error: string,
 *     message: string,
 *     detail?: array<string, mixed>,
 * }
 *
 * @phpstan-type Pagination array{
 *     nextCursor: string|null,
 *     hasMore: bool,
 * }
 *
 * @phpstan-type PageParams array{
 *     cursor?: string|null,
 *     limit?: int,
 * }
 *
 * @phpstan-type AuthResult array{
 *     workspaceId?: string,
 *     username: string,
 * }
 *
 * ---------------------------------------------------------------- designs
 *
 * A folder on the app's Templates page.
 * @phpstan-type DesignFolder array{
 *     id: string,
 *     name: string,
 * }
 *
 * `folder` is the folder it is in on the app's Templates page; `null` for none,
 * and for library templates. The answers of `designs->list()`, `iterate()`,
 * `get()`, `update()` and `duplicate()` have it: webhook events and other
 * answers leave it out. Moving a template to another folder doesn't change
 * `updatedAt` or send an event.
 * @phpstan-type Design array{
 *     id: string,
 *     name: string,
 *     orientation: 'landscape'|'portrait'|'square',
 *     pages: int,
 *     animated: bool,
 *     createdAt: string,
 *     updatedAt: string,
 *     folder?: DesignFolder|null,
 * }
 *
 * @phpstan-type ParameterType 'text'|'image'|'qr'|'shape'|'video'|'table'|'audio'|'subtitles'|'variable'|'voiceover'
 *
 * A table parameter's column: its `key` is what the table's rows take;
 * `type` `image` (cells take an image URL) or `qr` (the value of a QR code).
 * @phpstan-type TableColumnInfo array{
 *     key: string,
 *     title: string,
 *     type?: 'image'|'qr',
 * }
 *
 * Tables: `columns` in order, and the sample `rows` as a request sends them.
 * @phpstan-type TemplateParameter array{
 *     key: string,
 *     type: ParameterType,
 *     pages: list<int>,
 *     example: string,
 *     prompt?: string,
 *     columns?: list<TableColumnInfo>,
 *     rows?: list<array<string, string|int>>,
 *     repeat?: bool,
 * }
 *
 * @phpstan-type TemplateSize array{
 *     id: string,
 *     name: string,
 *     width: int,
 *     height: int,
 * }
 *
 * @phpstan-type DesignDetail array{
 *     id: string,
 *     name: string,
 *     orientation: 'landscape'|'portrait'|'square',
 *     pages: int,
 *     animated: bool,
 *     createdAt: string,
 *     updatedAt: string,
 *     folder?: DesignFolder|null,
 *     parameters: list<TemplateParameter>,
 *     sizes: list<TemplateSize>,
 * }
 *
 * @phpstan-type DesignPage array{
 *     designs: list<Design>,
 *     pagination: Pagination,
 * }
 *
 * `folder`: a folder's name (ignoring case) or id; not with `source` `library`.
 * @phpstan-type ListDesignsParams array{
 *     source?: 'workspace'|'library',
 *     q?: string,
 *     folder?: string,
 *     cursor?: string|null,
 *     limit?: int,
 * }
 *
 * A template's name (1 to 120 characters) and folder, for `designs->update()`
 * and `duplicate()`. `folder`: a folder of the app's Templates page, by its name
 * (ignoring case) or id; `null` for no folder. One that doesn't exist is a
 * NotFoundException, whose message names the workspace's folders.
 * @phpstan-type DesignPlace array{
 *     name?: string,
 *     folder?: string|null,
 * }
 *
 * @phpstan-type BrandValues array{
 *     colors?: list<string>,
 *     fonts?: list<string>,
 *     logo?: string,
 * }
 *
 * @phpstan-type DesignGenerateRequest array{
 *     prompt: string,
 *     size?: string,
 *     width?: int,
 *     height?: int,
 *     pages?: int,
 *     video?: bool,
 *     brand?: bool|BrandValues,
 *     referenceImageUrl?: string,
 *     name?: string,
 *     async?: bool,
 *     webhookUrl?: string,
 * }
 *
 * @phpstan-type GeneratedDesign array{
 *     id: string,
 *     name: string,
 *     orientation: 'landscape'|'portrait'|'square',
 *     pages: int,
 *     animated: bool,
 *     createdAt: string,
 *     updatedAt: string,
 *     folder?: DesignFolder|null,
 *     parameters: list<TemplateParameter>,
 *     sizes: list<TemplateSize>,
 *     editorUrl?: string,
 * }
 *
 * @phpstan-type DesignGenerateJob array{
 *     jobId: string,
 *     status: 'running'|'succeeded'|'failed',
 *     design?: GeneratedDesign,
 *     message?: string,
 *     changes?: list<string>,
 *     creditsCharged?: int,
 *     mock?: bool,
 *     error?: ApiErrorBody,
 *     createdAt: string,
 *     finishedAt?: string|null,
 * }
 *
 * @phpstan-type DesignGenerateAccepted array{
 *     jobId: string,
 *     status: 'running',
 * }
 *
 * @phpstan-type DesignGenerateCallback array{
 *     event: 'design.generate.completed'|'design.generate.failed',
 *     job: DesignGenerateJob,
 * }
 *
 * ---------------------------------------------------------------- render
 *
 * When one word of a cue's text is spoken (seconds on the video's timeline).
 * @phpstan-type SubtitleCueWord array{
 *     start: float|int,
 *     end: float|int,
 * }
 *
 * `words`: one entry per word of `text`, for word timing (optional).
 * @phpstan-type SubtitleCue array{
 *     start: float|int,
 *     end: float|int,
 *     text: string,
 *     words?: list<SubtitleCueWord>,
 * }
 *
 * One row of a table: an array keyed by column (`_row`: `group` or
 * `subtotal`, `_indent`: 1 to 3), or its cells in column order.
 * @phpstan-type TableRow array<string, string|int|float|bool|null>|list<string|int|float|bool|null>
 *
 * Keys: `title`, `page2@title`, `title.color`, `page2@title.color`,
 * `page.backgroundColor`, `audio`, `audio.volume`, `page2@audio`,
 * `subtitles` (`"auto"` makes them from the video's sound),
 * `subtitles.style.<field>`, a table's key (`items`: its rows, or text with
 * one row per line), a repeating group's key (its items, an array per item
 * keyed by field), an image's `photo.autoCrop` (`true`: crop this render's
 * picture around its faces and main subject). A text value can have styled
 * words, with HTML tags (`Save <b>50%</b> today`) or, on a layer that has some
 * in the template, `**words**`. `null` clears a value; lists: cues for
 * `subtitles`, rows for a table, items for a repeating group.
 * @phpstan-type Modifications array<string, string|int|float|bool|null|list<SubtitleCue>|list<TableRow>>
 *
 * `avif`: the smallest images at the same quality, for web pages (at most 20
 * megapixels; social platforms don't take them). `mov` and `mkv` hold the
 * same video as `mp4`.
 * @phpstan-type RenderFormat 'png'|'jpeg'|'jpg'|'webp'|'avif'|'pdf'|'mp4'|'mov'|'mkv'|'webm'|'gif'
 * @phpstan-type OutputFormat 'png'|'jpeg'|'webp'|'avif'|'pdf'|'mp4'|'mov'|'mkv'|'webm'|'gif'
 * @phpstan-type CmykProfile 'fogra39'|'fogra51'|'fogra52'|'fogra47'|'fogra29'|'fogra40'|'fogra45'|'ifra26'|'gracol2013'|'gracol2013-uncoated'|'swop2013'|'japan2011'|'gracol2006'
 * @phpstan-type CompressPreset 'ebook'|'screen'|'printer'|'prepress'
 *
 * Experimental, PDF only.
 * @phpstan-type CmykOptions array{
 *     profile?: CmykProfile,
 * }
 *
 * Experimental, PDF only.
 * @phpstan-type CompressOptions array{
 *     preset?: CompressPreset,
 *     dpi?: int,
 * }
 *
 * PDF only: the document information (title, author, subject, keywords),
 * and `dpi`, the paper size (the design's pixels per inch; default 96). For a
 * print shop: `bleed`, paper past the cut on every side, filled with the
 * design's mirrored edges (a length with its unit such as `'3mm'`, `'0.125in'`
 * or `'9pt'`, or a number of the design's pixels; up to 1 inch), and
 * `cropMarks`, thin lines at the corners that show where to cut.
 * `outlineText` draws the text as shapes, so that the file has no fonts; it
 * looks the same, but can't be selected, searched or read aloud any more.
 * @phpstan-type PdfOptions array{
 *     title?: string,
 *     author?: string,
 *     subject?: string,
 *     keywords?: list<string>,
 *     dpi?: int,
 *     bleed?: string|int|float,
 *     cropMarks?: bool,
 *     outlineText?: bool,
 * }
 *
 * @phpstan-type TransitionType 'none'|'fade'|'fadeBlack'|'fadeWhite'|'blur'|'slideLeft'|'slideRight'|'slideUp'|'slideDown'|'whip'|'stack'|'wipe'|'wipeLeft'|'wipeUp'|'diagonal'|'split'|'circle'|'zoom'|'zoomOut'|'spin'|'flip'
 *
 * Videos only: one transition between every page (`duration` in seconds, 0.1 to 2).
 * @phpstan-type TransitionOptions array{
 *     type: TransitionType,
 *     duration?: int|float,
 * }
 *
 * Also save the files to your own storage: a storage connection's id (up to
 * 64 characters) and a folder (up to 200 characters: a path in the bucket or
 * container, `''` for the top, or a Drive folder name or link). Without a
 * folder, the connection's own folder.
 * @phpstan-type StorageOptions array{
 *     connection: string,
 *     folder?: string,
 * }
 *
 * `type: 'file'` answers with the file itself: use `renderFile()`.
 * `frameRate`, `length`, `from`, `to`, `splitPages` and `transition` are
 * for videos; `pdf` for PDFs. `storage` also saves the files to your own
 * storage, with every `type`, `sizes` and render jobs. `sizes`: 1 to 50
 * sizes in one call, at most 50 pages in all (pages × sizes). `subtitles`:
 * videos except `gif`.
 * @phpstan-type RenderOptions array{
 *     type?: 'url'|'base64'|'file',
 *     format?: RenderFormat,
 *     scale?: int|float,
 *     quality?: int,
 *     includePages?: list<int>,
 *     size?: string,
 *     sizes?: list<string>,
 *     subtitles?: 'srt'|'vtt',
 *     frameRate?: int,
 *     length?: int|float,
 *     from?: int|float,
 *     to?: int|float,
 *     splitPages?: bool,
 *     transition?: TransitionType|TransitionOptions,
 *     name?: string,
 *     pdf?: PdfOptions,
 *     storage?: StorageOptions,
 *     cmyk?: bool|CmykOptions,
 *     compress?: bool|CompressOptions,
 * }
 *
 * @phpstan-type RenderAiOptions array{
 *     onError?: 'fail'|'fallback',
 * }
 *
 * `tag` (render jobs only) comes back as the job's `tag`. `lang` alone sets
 * the design's language; with `translate` it is also the language to
 * translate into, and `translateNote` says what the design is about.
 * @phpstan-type RenderRequest array{
 *     templateId: string,
 *     modifications?: Modifications,
 *     response?: RenderOptions,
 *     async?: bool,
 *     webhookUrl?: string,
 *     tag?: string,
 *     expiresIn?: int,
 *     translate?: bool,
 *     lang?: string,
 *     translateNote?: string,
 *     ai?: RenderAiOptions,
 * }
 *
 * What `renderFile()` takes: a RenderRequest without `webhookUrl`, `tag`
 * and `expiresIn` (`async` is dropped; `response.type` is always `file`).
 * @phpstan-type RenderFileRequest array{
 *     templateId: string,
 *     modifications?: Modifications,
 *     response?: RenderFileOptions,
 *     async?: bool,
 *     translate?: bool,
 *     lang?: string,
 *     translateNote?: string,
 *     ai?: RenderAiOptions,
 * }
 *
 * RenderOptions without `sizes`: `renderFile()` returns one file.
 * @phpstan-type RenderFileOptions array{
 *     type?: 'url'|'base64'|'file',
 *     format?: RenderFormat,
 *     scale?: int|float,
 *     quality?: int,
 *     includePages?: list<int>,
 *     size?: string,
 *     subtitles?: 'srt'|'vtt',
 *     frameRate?: int,
 *     length?: int|float,
 *     from?: int|float,
 *     to?: int|float,
 *     splitPages?: bool,
 *     transition?: TransitionType|TransitionOptions,
 *     name?: string,
 *     pdf?: PdfOptions,
 *     storage?: StorageOptions,
 *     cmyk?: bool|CmykOptions,
 *     compress?: bool|CompressOptions,
 * }
 *
 * @phpstan-type SizedContent array{
 *     size: string,
 *     name: string,
 *     width: int,
 *     height: int,
 *     pages: list<int>,
 *     url?: string,
 *     urls?: list<string>,
 * }
 *
 * Where a storage connection saves files.
 * @phpstan-type StorageProvider 's3'|'r2'|'azure'|'google_drive'
 *
 * One saved file: its path in the bucket or container (or the Drive folder
 * and name), and a link to see it (null when there is none).
 * @phpstan-type StorageResultFile array{
 *     path: string,
 *     url: string|null,
 * }
 *
 * With `response.storage`: what was saved to your own storage, or why not.
 * `provider` is null when the connection was deleted. When `status` is
 * `failed`, `error` says why and `files` lists the files saved before it.
 * The render itself succeeded, and its answer has a warning.
 * @phpstan-type StorageResult array{
 *     connection: string,
 *     provider: StorageProvider|null,
 *     status: 'succeeded'|'failed',
 *     files: list<StorageResultFile>,
 *     error?: string,
 * }
 *
 * @phpstan-type RenderResult array{
 *     content: string|list<string>|list<SizedContent>,
 *     urls?: list<string>,
 *     expiresAt?: string,
 *     permanentUrls?: list<string>,
 *     type: 'url'|'base64',
 *     format: OutputFormat,
 *     pages: list<int>,
 *     credits: int,
 *     renderId: string,
 *     responseTime: int|float,
 *     duration?: int|float,
 *     durations?: list<int|float>,
 *     name?: string,
 *     subtitles?: string,
 *     aiCredits?: int,
 *     storage?: StorageResult,
 * }
 *
 * What `render()` returns: the result, and the API's non-fatal warnings, such
 * as modification keys that matched nothing or a value too long for its text
 * box (with about how many characters fit).
 * @phpstan-type RenderOutput array{
 *     data: RenderResult,
 *     warnings: list<string>,
 * }
 *
 * @phpstan-type RenderJobAccepted array{
 *     jobId: string,
 *     status: 'queued'|'running',
 * }
 *
 * `succeeded`, `failed` and `canceled` are final.
 * @phpstan-type RenderJobStatus 'queued'|'running'|'succeeded'|'failed'|'canceled'
 *
 * @phpstan-type RenderJob array{
 *     id: string,
 *     status: RenderJobStatus,
 *     progress: int|float,
 *     format: OutputFormat,
 *     templateId: string|null,
 *     tag: string|null,
 *     createdAt: string,
 *     startedAt: string|null,
 *     finishedAt: string|null,
 *     result: RenderResult|null,
 *     error: ApiErrorBody|null,
 *     warnings?: list<string>,
 * }
 *
 * A job that `wait()` returned: `status` is `succeeded` and `result` is set.
 * @phpstan-type SucceededRenderJob array{
 *     id: string,
 *     status: 'succeeded',
 *     progress: int|float,
 *     format: OutputFormat,
 *     templateId: string|null,
 *     tag: string|null,
 *     createdAt: string,
 *     startedAt: string|null,
 *     finishedAt: string|null,
 *     result: RenderResult,
 *     error: null,
 *     warnings?: list<string>,
 * }
 *
 * @phpstan-type RenderJobCallback array{
 *     event: 'render.completed'|'render.failed'|'render.canceled',
 *     job: RenderJob,
 * }
 *
 * @phpstan-type RenderJobPage array{
 *     jobs: list<RenderJob>,
 *     pagination: Pagination,
 * }
 *
 * @phpstan-type ListRenderJobsParams array{
 *     status?: RenderJobStatus,
 *     cursor?: string|null,
 *     limit?: int,
 * }
 *
 * ---------------------------------------------------------------- render log
 *
 * @phpstan-type RenderOutputFile array{
 *     url: string,
 *     page: int|null,
 *     size?: string,
 *     expiresAt?: string,
 *     permanentUrl?: string,
 * }
 *
 * @phpstan-type RenderSource 'api'|'editor'|'signed-url'|'dynamic-url'|'form'|'workflow'|'shopify'|'webflow'
 *
 * @phpstan-type RenderItem array{
 *     id: string,
 *     createdAt: string,
 *     designId: string|null,
 *     designName: string|null,
 *     source: RenderSource,
 *     format: OutputFormat,
 *     pages: int,
 *     credits: int,
 *     status: 'succeeded'|'failed',
 *     durationMs: int,
 *     outputs: list<RenderOutputFile>,
 *     error: string|null,
 *     cached: bool,
 *     filesExpireAt: string|null,
 *     filesDeleted: bool,
 * }
 *
 * @phpstan-type RenderTotals array{
 *     periodStart: string,
 *     periodEnd: string,
 *     creditsUsed: int,
 *     creditsQuota: int|null,
 *     creditsRemaining: int|null,
 *     workspaceCreditsUsed: int,
 * }
 *
 * @phpstan-type RenderPage array{
 *     renders: list<RenderItem>,
 *     pagination: Pagination,
 *     totals: RenderTotals,
 * }
 *
 * @phpstan-type ListRendersParams array{
 *     status?: 'succeeded'|'failed',
 *     designId?: string,
 *     cursor?: string|null,
 *     limit?: int,
 * }
 *
 * ---------------------------------------------------------------- storage connections
 *
 * The Google account a Google Drive connection saves with.
 * @phpstan-type StorageGoogleAccount array{
 *     id: string,
 *     email: string,
 *     status: string,
 * }
 *
 * A place of your own where renders can also be saved (`response.storage`).
 * Added on the app's Storage page; the secret is never returned. Which
 * fields are set depends on `provider`: `bucket` and `accessKeyId` (S3 and
 * R2), `region` (S3), `accountId` and `jurisdiction` (R2), `accountName`,
 * `container` and `sasExpiresAt` (Azure), `googleAccount` (Google Drive;
 * null when that account was removed). `secretTail` is the secret's last 4
 * characters.
 * @phpstan-type StorageConnection array{
 *     id: string,
 *     name: string,
 *     provider: StorageProvider,
 *     folder: string,
 *     bucket?: string,
 *     region?: string,
 *     accountId?: string,
 *     jurisdiction?: 'default'|'eu',
 *     accessKeyId?: string,
 *     secretTail?: string,
 *     accountName?: string,
 *     container?: string,
 *     sasExpiresAt?: string|null,
 *     googleAccount?: StorageGoogleAccount|null,
 *     createdAt: string,
 *     lastUsedAt: string|null,
 * }
 *
 * ---------------------------------------------------------------- signed URLs
 *
 * @phpstan-type SignedUrlOptions array{
 *     format?: 'png'|'jpeg'|'jpg'|'webp'|'avif'|'pdf',
 *     scale?: int|float,
 *     quality?: int,
 *     includePages?: list<int>,
 *     size?: string,
 * }
 *
 * @phpstan-type SignedUrlRequest array{
 *     templateId: string,
 *     modifications?: array<string, string|int|float|bool|null>,
 *     response?: SignedUrlOptions,
 *     expiresIn?: int,
 *     cacheSeconds?: int,
 * }
 *
 * @phpstan-type SignedUrl array{
 *     url: string,
 *     templateId: string,
 *     format: 'png'|'jpeg'|'webp'|'avif'|'pdf',
 *     expiresAt: string,
 * }
 *
 * @phpstan-type SignedUrlResponse array{
 *     data: SignedUrl,
 *     warnings?: list<string>,
 * }
 *
 * @phpstan-type SignedUrlKeyRotation array{
 *     rotatedAt: string,
 * }
 *
 * ---------------------------------------------------------------- social
 *
 * @phpstan-type SocialPlatform 'instagram'|'facebook'|'linkedin'|'linkedin_page'|'x'|'tiktok'|'youtube'|'pinterest'|'bluesky'|'threads'|'buffer'
 *
 * `firstComment`: posts to it can have a first comment
 * (`options.<platform>.firstComment`). Always `true` for LinkedIn; for a
 * Facebook Page, `true` when it was connected with permission to comment.
 * @phpstan-type SocialAccount array{
 *     id: string,
 *     platform: SocialPlatform,
 *     platformName: string,
 *     name: string,
 *     username?: string|null,
 *     avatarUrl?: string|null,
 *     status: 'active'|'needs_reconnect',
 *     statusReason?: string|null,
 *     sandbox: bool,
 *     reconnectBy?: string|null,
 *     firstComment?: bool,
 *     createdAt: string,
 *     lastPostedAt?: string|null,
 * }
 *
 * @phpstan-type InstagramPostOptions array{
 *     shareToFeed?: bool,
 * }
 *
 * Facebook: `title` is the video title (255 characters). `firstComment` is
 * posted as the Page's comment right after the post (1,250 characters), only
 * for Pages whose account has `firstComment` `true`. If it can't be posted,
 * the post still goes out, with a warning.
 * @phpstan-type FacebookPostOptions array{
 *     title?: string,
 *     firstComment?: string,
 * }
 *
 * LinkedIn: `firstComment` is posted as a comment right after the post
 * (1,250 characters).
 * @phpstan-type LinkedInPostOptions array{
 *     firstComment?: string,
 *     documentTitle?: string,
 *     visibility?: 'PUBLIC'|'CONNECTIONS',
 * }
 *
 * @phpstan-type XPostOptions array{}
 *
 * @phpstan-type TikTokPostOptions array{
 *     draft?: bool,
 *     privacyLevel?: 'PUBLIC_TO_EVERYONE'|'MUTUAL_FOLLOW_FRIENDS'|'FOLLOWER_OF_CREATOR'|'SELF_ONLY',
 *     allowComment?: bool,
 *     allowDuet?: bool,
 *     allowStitch?: bool,
 *     commercialContent?: bool,
 *     yourBrand?: bool,
 *     brandedContent?: bool,
 *     aiGenerated?: bool,
 *     title?: string,
 *     autoAddMusic?: bool,
 *     videoCoverTimestampMs?: int,
 * }
 *
 * @phpstan-type YouTubePostOptions array{
 *     title?: string,
 *     privacy?: 'public'|'unlisted'|'private',
 *     madeForKids?: bool,
 *     tags?: list<string>,
 *     categoryId?: string,
 *     aiGenerated?: bool,
 * }
 *
 * @phpstan-type PinterestPostOptions array{
 *     boardId?: string,
 *     title?: string,
 *     link?: string,
 *     altText?: string,
 * }
 *
 * @phpstan-type BlueskyPostOptions array{
 *     altText?: string,
 * }
 *
 * Threads: captions up to 500 characters and 5 different links; one image or
 * video, or a carousel of 2 to 20. `replyControl`: who can reply (default
 * everyone); `topicTag`: the post's one topic, without # (default: the
 * caption's first #tag); `aiGenerated`: labels the post as made with AI.
 * @phpstan-type ThreadsPostOptions array{
 *     altText?: string,
 *     replyControl?: 'everyone'|'accounts_you_follow'|'followers_only'|'mentioned_only',
 *     topicTag?: string,
 *     aiGenerated?: bool,
 * }
 *
 * @phpstan-type BufferPostOptions array{
 *     mode?: 'queue'|'next'|'now'|'draft',
 *     instagramType?: 'post'|'story'|'reel',
 *     facebookType?: 'post'|'story'|'reel',
 *     pinterestBoardId?: string,
 *     title?: string,
 *     link?: string,
 *     youtubeCategoryId?: string,
 * }
 *
 * @phpstan-type SocialPostOptions array{
 *     instagram?: InstagramPostOptions,
 *     facebook?: FacebookPostOptions,
 *     linkedin?: LinkedInPostOptions,
 *     linkedin_page?: LinkedInPostOptions,
 *     x?: XPostOptions,
 *     tiktok?: TikTokPostOptions,
 *     youtube?: YouTubePostOptions,
 *     pinterest?: PinterestPostOptions,
 *     bluesky?: BlueskyPostOptions,
 *     threads?: ThreadsPostOptions,
 *     buffer?: BufferPostOptions,
 * }
 *
 * An account with its own caption or options (or just its id, as a string).
 * @phpstan-type SocialPostAccount array{
 *     id: string,
 *     caption?: string,
 *     options?: array<string, mixed>,
 * }
 *
 * @phpstan-type SocialPostRenderOptions array{
 *     format?: 'png'|'jpeg'|'jpg'|'webp'|'pdf'|'mp4',
 *     scale?: int|float,
 *     quality?: int,
 *     includePages?: list<int>,
 * }
 *
 * `scheduledAt`: ISO 8601; without an offset it is read in `timezone`. Omit to
 * post now. In `social->posts->update()`, leaving it out keeps the post's time,
 * and `null` takes the time off: a scheduled post then goes out now.
 * @phpstan-type SocialPostInput array{
 *     templateId?: string,
 *     modifications?: Modifications,
 *     response?: SocialPostRenderOptions,
 *     renderId?: string,
 *     mediaUrls?: list<string>,
 *     accounts?: list<string|SocialPostAccount>,
 *     caption?: string,
 *     captions?: array<string, string>,
 *     options?: SocialPostOptions,
 *     scheduledAt?: string|null,
 *     timezone?: string,
 *     draft?: bool,
 * }
 *
 * @phpstan-type SocialMedia array{
 *     kind: 'image'|'video'|'pdf',
 *     contentType: string,
 *     url: string,
 *     expiresAt?: string,
 *     bytes?: int,
 *     width?: int,
 *     height?: int,
 *     durationSec?: int|float,
 *     pages?: int,
 * }
 *
 * @phpstan-type SocialTargetStatus 'draft'|'queued'|'rendering'|'publishing'|'published'|'failed'|'canceled'
 *
 * @phpstan-type SocialTargetError array{
 *     kind: 'auth'|'transient'|'permanent'|'validation',
 *     code: string,
 *     message: string,
 * }
 *
 * @phpstan-type SocialPostTarget array{
 *     id: string,
 *     accountId?: string|null,
 *     platform: SocialPlatform,
 *     accountName: string,
 *     status: SocialTargetStatus,
 *     caption: string,
 *     permalink?: string|null,
 *     externalId?: string|null,
 *     error?: SocialTargetError|null,
 *     warnings: list<string>,
 *     attempts: int,
 *     nextAttemptAt?: string|null,
 *     publishedAt?: string|null,
 *     credits?: int|null,
 * }
 *
 * @phpstan-type SocialPostStatus 'draft'|'scheduled'|'queued'|'rendering'|'publishing'|'published'|'partial'|'failed'|'canceled'
 *
 * @phpstan-type SocialPost array{
 *     id: string,
 *     status: SocialPostStatus,
 *     caption: string,
 *     captions?: array<string, string>,
 *     options?: array<string, mixed>,
 *     media?: list<SocialMedia>|null,
 *     mediaSource?: array<string, mixed>,
 *     renderJobId?: string|null,
 *     renderId?: string|null,
 *     scheduledAt?: string|null,
 *     timezone?: string|null,
 *     source?: 'app'|'api'|'mcp',
 *     error?: ApiErrorBody|null,
 *     createdAt: string,
 *     updatedAt?: string,
 *     finishedAt?: string|null,
 *     targets: list<SocialPostTarget>,
 * }
 *
 * @phpstan-type SocialIssue array{
 *     level: 'error'|'warning',
 *     code: string,
 *     message: string,
 * }
 *
 * @phpstan-type SocialTargetIssues array{
 *     accountId: string,
 *     platform: SocialPlatform,
 *     accountName: string,
 *     credits: int,
 *     errors: list<SocialIssue>,
 *     warnings: list<SocialIssue>,
 * }
 *
 * @phpstan-type SocialPostCreated array{
 *     post: SocialPost,
 *     checks: list<SocialTargetIssues>,
 * }
 *
 * What `social->posts->update()` returns: the post after the change, and what to
 * know about each account.
 * @phpstan-type SocialPostUpdated SocialPostCreated
 *
 * @phpstan-type SocialPostPage array{
 *     posts: list<SocialPost>,
 *     pagination: Pagination,
 * }
 *
 * @phpstan-type ListSocialPostsParams array{
 *     status?: string,
 *     cursor?: string|null,
 *     limit?: int,
 * }
 *
 * @phpstan-type SocialPostEvent array{
 *     post: SocialPost,
 *     target: SocialPostTarget,
 * }
 *
 * ---------------------------------------------------------------- social analytics
 *
 * @phpstan-type SocialMetricName 'impressions'|'reach'|'likes'|'comments'|'shares'|'saves'|'clicks'|'engagement'
 *
 * A metric is `null` when the platform doesn't report it.
 * @phpstan-type SocialMetricValues array{
 *     impressions: int|float|null,
 *     reach: int|float|null,
 *     likes: int|float|null,
 *     comments: int|float|null,
 *     shares: int|float|null,
 *     saves: int|float|null,
 *     clicks: int|float|null,
 *     engagement: int|float|null,
 * }
 *
 * `platform` and `accountId` take one value or a list.
 * @phpstan-type SocialAnalyticsParams array{
 *     from?: string,
 *     to?: string,
 *     platform?: SocialPlatform|list<SocialPlatform>,
 *     accountId?: string|list<string>,
 * }
 *
 * @phpstan-type SocialAnalyticsRange array{
 *     from: string,
 *     to: string,
 *     days: int,
 *     timezone: string,
 *     historyDays: int,
 *     limited: bool,
 * }
 *
 * @phpstan-type DayRange array{
 *     from: string,
 *     to: string,
 * }
 *
 * @phpstan-type SocialAnalyticsOverview array{
 *     range: SocialAnalyticsRange,
 *     previousRange: DayRange,
 *     available: list<SocialMetricName>,
 *     totals: SocialMetricValues,
 *     previous: SocialMetricValues,
 *     change: SocialMetricValues,
 *     engagementRate: int|float|null,
 *     postsPublished: int,
 *     previousPostsPublished: int,
 * }
 *
 * @phpstan-type SocialAnalyticsDay array{
 *     day: string,
 *     postsPublished: int,
 *     impressions: int|float|null,
 *     reach: int|float|null,
 *     likes: int|float|null,
 *     comments: int|float|null,
 *     shares: int|float|null,
 *     saves: int|float|null,
 *     clicks: int|float|null,
 *     engagement: int|float|null,
 * }
 *
 * @phpstan-type SocialAnalyticsDaily array{
 *     range: SocialAnalyticsRange,
 *     available: list<SocialMetricName>,
 *     days: list<SocialAnalyticsDay>,
 * }
 *
 * @phpstan-type SocialPostMetrics array{
 *     id: string,
 *     accountId: string,
 *     accountName: string,
 *     platform: SocialPlatform,
 *     platformName?: string,
 *     externalId: string,
 *     postId?: string|null,
 *     origin: 'app'|'imported',
 *     permalink?: string|null,
 *     caption: string,
 *     mediaType?: string|null,
 *     thumbnailUrl?: string|null,
 *     publishedAt: string,
 *     metrics: SocialMetricValues,
 *     engagementRate?: int|float|null,
 *     status: 'active'|'done'|'unavailable'|'gone',
 *     statusReason?: string|null,
 *     lastFetchedAt?: string|null,
 * }
 *
 * @phpstan-type BestTimeWeekday array{
 *     weekday: int,
 *     name: string,
 *     posts: int,
 *     average: int|float|null,
 * }
 *
 * @phpstan-type BestTimeHour array{
 *     hour: int,
 *     posts: int,
 *     average: int|float|null,
 * }
 *
 * @phpstan-type Weekday array{
 *     weekday: int,
 *     name: string,
 * }
 *
 * @phpstan-type BestTimes array{
 *     basedOnPosts: int,
 *     enoughData: bool,
 *     metric: 'engagement'|'impressions',
 *     timezone: string,
 *     weekdays: list<BestTimeWeekday>,
 *     hours: list<BestTimeHour>,
 *     bestWeekday: Weekday|null,
 *     bestHour: int|null,
 * }
 *
 * @phpstan-type PlatformSummary array{
 *     platform: SocialPlatform,
 *     platformName: string,
 *     posts: int,
 *     totals: SocialMetricValues,
 *     averages: SocialMetricValues,
 *     engagementRate: int|float|null,
 * }
 *
 * @phpstan-type SocialAnalyticsInsights array{
 *     range: SocialAnalyticsRange,
 *     topPosts: list<SocialPostMetrics>,
 *     bestTimes: BestTimes,
 *     platforms: list<PlatformSummary>,
 * }
 *
 * ---------------------------------------------------------------- AI
 *
 * @phpstan-type AiPrice array{
 *     operation: 'text'|'design'|'vision'|'image'|'image_hd'|'background_local'|'background_model'|'tts'|'stt'|'video'|'embedding',
 *     credits: int,
 *     per: int,
 *     unit: 'word'|'call'|'image'|'character'|'second'|'input',
 *     label: string,
 * }
 *
 * @phpstan-type AiCredits array{
 *     planCode: string,
 *     used: int,
 *     reserved: int,
 *     limit: int|null,
 *     remaining: int|null,
 *     periodStart: string,
 *     periodEnd: string,
 *     active: bool,
 *     oneTime: bool,
 * }
 *
 * @phpstan-type AiStatus array{
 *     status: 'live'|'mock'|'off',
 *     models: array<string, string>,
 *     prices: list<AiPrice>,
 *     credits: AiCredits,
 * }
 *
 * @phpstan-type BrandAssetKind 'image'|'video'|'audio'|'font'|'color'
 *
 * A file or a color in the workspace's brand library. `url` is ready for an
 * image, video or audio parameter in `modifications`; for a color it is its hex
 * value. `size` is in bytes. Colors have `hex`; fonts have `family` (for
 * `<key>.fontFamily`), `weight` and `style` (`italic`, or `null` for upright).
 * @phpstan-type BrandAsset array{
 *     id: string,
 *     kind: BrandAssetKind,
 *     name: string,
 *     url: string,
 *     mimeType?: string|null,
 *     size?: int|null,
 *     createdAt?: string,
 *     tags: list<string>,
 *     meta?: array<string, mixed>|null,
 *     hex?: string,
 *     family?: string|null,
 *     weight?: int|null,
 *     style?: string|null,
 * }
 *
 * @phpstan-type BrandAssetPage array{
 *     assets: list<BrandAsset>,
 *     pagination: Pagination,
 * }
 *
 * `tag`: only assets with this tag. `q`: only assets whose name, font family,
 * color or tags contain this text, ignoring case (at most 100 characters).
 * @phpstan-type ListAssetsParams array{
 *     kind?: BrandAssetKind,
 *     tag?: string,
 *     q?: string,
 *     cursor?: string|null,
 *     limit?: int,
 * }
 *
 * A file to upload: an Upload, a file path, or an open stream.
 * @phpstan-type FileInput Upload|string|resource
 *
 * A file for the brand library: a public `url`, or a `file`. Images (PNG, JPEG,
 * GIF, WebP up to 10 MB, SVG up to 5 MB), videos (MP4, WebM up to 100 MB and 5
 * minutes), audio (MP3, M4A, WAV, Ogg up to 30 MB) and fonts (TTF, OTF, WOFF,
 * WOFF2 up to 2 MB). `kind` refuses any other kind of file. `name`: up to 120
 * characters (default: the file name). `tags`: up to 20, of letters, digits,
 * spaces, `-`, `_` and `.`. `family`, `weight` (1 to 1000) and `style` are for
 * fonts (default: what the file says).
 * @phpstan-type UploadAssetInput array{
 *     url?: string,
 *     file?: FileInput,
 *     filename?: string,
 *     kind?: 'image'|'video'|'audio'|'font',
 *     name?: string,
 *     tags?: list<string>,
 *     family?: string,
 *     weight?: int,
 *     style?: 'normal'|'italic',
 * }
 *
 * `hex`: `#e11d48` or `#f00`. `name`: up to 120 characters (default: its hex value).
 * @phpstan-type ColorAssetInput array{
 *     hex: string,
 *     name?: string,
 *     tags?: list<string>,
 * }
 *
 * What you send replaces the old value: `tags` the whole list (`[]` removes them
 * all). `hex` is for colors; templates that already use the color keep the old one.
 * @phpstan-type AssetUpdateInput array{
 *     name?: string,
 *     tags?: list<string>,
 *     hex?: string,
 * }
 *
 * The picture (PNG, JPEG, GIF or WebP up to 10 MB): a public `url`, or a `file`.
 * @phpstan-type RemoveBackgroundInput array{
 *     url?: string,
 *     file?: FileInput,
 *     filename?: string,
 *     name?: string,
 * }
 *
 * @phpstan-type BackgroundRemoval array{
 *     url: string,
 *     width?: int|null,
 *     height?: int|null,
 *     method: 'local'|'model',
 *     model: string,
 *     scaled: bool,
 *     creditsCharged: int,
 *     asset: BrandAsset,
 * }
 *
 * The audio (MP3, M4A, WAV, Ogg) or video (MP4, WebM), up to 100 MB: a public
 * `url`, or a `file`.
 * @phpstan-type TranscribeInput array{
 *     url?: string,
 *     file?: FileInput,
 *     filename?: string,
 *     language?: string,
 *     style?: 'standard'|'short',
 *     maxCharsPerLine?: int,
 *     maxLines?: int,
 *     start?: int|float,
 *     duration?: int|float,
 *     offset?: int|float,
 *     words?: bool,
 * }
 *
 * @phpstan-type TranscriptWord array{
 *     word: string,
 *     start: int|float,
 *     end: int|float,
 * }
 *
 * @phpstan-type Transcription array{
 *     language?: string|null,
 *     duration: int|float,
 *     text: string,
 *     cues: list<SubtitleCue>,
 *     srt: string,
 *     vtt: string,
 *     words?: list<TranscriptWord>,
 *     creditsCharged: int,
 *     model?: string,
 *     mock?: bool,
 * }
 *
 * ---------------------------------------------------------------- workflows
 *
 * @phpstan-type WorkflowSecret array{
 *     set: true,
 *     tail?: string,
 * }
 *
 * @phpstan-type WorkflowTrigger array{
 *     kind: 'manual'|'schedule'|'webhook'|'new_rows',
 *     frequency?: 'hourly'|'daily'|'weekly'|'monthly'|'custom',
 *     minute?: int,
 *     time?: string,
 *     dayOfWeek?: int,
 *     dayOfMonth?: int,
 *     cron?: string,
 *     timezone?: string,
 *     intervalMinutes?: 15|30|60|180|360|720|1440,
 * }
 *
 * @phpstan-type WorkflowAction array{
 *     kind: 'render',
 *     templateId: string,
 *     mapping?: array<string, string>,
 *     format?: 'png'|'jpeg'|'webp'|'pdf'|'mp4',
 *     scale?: int|float,
 *     quality?: int,
 *     includePages?: list<int>,
 * }
 *
 * A workflow's steps (version 1). The fields of each kind of source,
 * transform and delivery are in the API reference ("WorkflowDefinition").
 * @phpstan-type WorkflowDefinition array{
 *     version: 1,
 *     trigger: WorkflowTrigger,
 *     source: array<string, mixed>,
 *     transforms?: list<array<string, mixed>>,
 *     action: WorkflowAction,
 *     deliver?: list<array<string, mixed>>,
 * }
 *
 * @phpstan-type WorkflowCreateInput array{
 *     name?: string,
 *     description?: string|null,
 *     definition?: WorkflowDefinition,
 *     starter?: string,
 * }
 *
 * @phpstan-type WorkflowUpdateInput array{
 *     name?: string,
 *     description?: string|null,
 *     definition?: WorkflowDefinition,
 *     status?: 'draft'|'active',
 * }
 *
 * @phpstan-type WorkflowRunRequest array{
 *     payload?: mixed,
 *     maxRows?: int,
 * }
 *
 * @phpstan-type WorkflowRunStatus 'queued'|'running'|'succeeded'|'partial'|'failed'|'canceled'
 *
 * @phpstan-type WorkflowRunError array{
 *     code: string,
 *     message: string,
 * }
 *
 * @phpstan-type WorkflowRun array{
 *     id: string,
 *     workflowId: string,
 *     trigger: 'manual'|'schedule'|'webhook'|'new_rows'|'api'|'mcp',
 *     status: WorkflowRunStatus,
 *     rowsTotal: int,
 *     rowsSucceeded: int,
 *     rowsFailed: int,
 *     rowsSkipped: int,
 *     credits: int,
 *     error?: WorkflowRunError|null,
 *     warnings: list<string>,
 *     createdAt: string,
 *     startedAt?: string|null,
 *     finishedAt?: string|null,
 * }
 *
 * @phpstan-type WorkflowRowDelivery array{
 *     stepId: string,
 *     kind: string,
 *     status: 'succeeded'|'failed'|'sandbox',
 *     message?: string,
 *     url?: string,
 * }
 *
 * @phpstan-type WorkflowRunRow array{
 *     index: int,
 *     status: 'pending'|'running'|'succeeded'|'partial'|'failed'|'skipped',
 *     values: array<string, string>,
 *     rowNumber?: int|null,
 *     modifications?: array<string, string>|null,
 *     renderId?: string|null,
 *     urls: list<string>,
 *     credits: int,
 *     deliveries: list<WorkflowRowDelivery>,
 *     error?: WorkflowRunError|null,
 * }
 *
 * A run with each row's result (at most 1,000 rows).
 * @phpstan-type WorkflowRunWithRows array{
 *     id: string,
 *     workflowId: string,
 *     trigger: 'manual'|'schedule'|'webhook'|'new_rows'|'api'|'mcp',
 *     status: WorkflowRunStatus,
 *     rowsTotal: int,
 *     rowsSucceeded: int,
 *     rowsFailed: int,
 *     rowsSkipped: int,
 *     credits: int,
 *     error?: WorkflowRunError|null,
 *     warnings: list<string>,
 *     createdAt: string,
 *     startedAt?: string|null,
 *     finishedAt?: string|null,
 *     rows: list<WorkflowRunRow>,
 * }
 *
 * @phpstan-type WorkflowRunPage array{
 *     runs: list<WorkflowRun>,
 *     pagination: Pagination,
 * }
 *
 * The `data` of `workflow.run.*` webhook events.
 * @phpstan-type WorkflowRunEvent array{
 *     id: string,
 *     workflowId: string,
 *     workflowName: string,
 *     trigger: 'manual'|'schedule'|'webhook'|'new_rows'|'api'|'mcp',
 *     status: WorkflowRunStatus,
 *     rowsTotal: int,
 *     rowsSucceeded: int,
 *     rowsFailed: int,
 *     rowsSkipped: int,
 *     credits: int,
 *     error?: WorkflowRunError|null,
 *     warnings: list<string>,
 *     createdAt: string,
 *     startedAt?: string|null,
 *     finishedAt?: string|null,
 * }
 *
 * @phpstan-type WorkflowProblem array{
 *     stepId: string,
 *     message: string,
 * }
 *
 * @phpstan-type WorkflowTriggerSummary array{
 *     kind: string,
 *     summary: string,
 * }
 *
 * @phpstan-type Workflow array{
 *     id: string,
 *     name: string,
 *     description?: string|null,
 *     status: 'draft'|'active',
 *     definition: WorkflowDefinition,
 *     steps: int,
 *     problems: list<WorkflowProblem>,
 *     trigger: WorkflowTriggerSummary,
 *     nextRunAt?: string|null,
 *     lastRunAt?: string|null,
 *     lastRun?: WorkflowRun|null,
 *     webhookUrl?: string|null,
 *     createdAt: string,
 *     updatedAt: string,
 * }
 *
 * ---------------------------------------------------------------- webhooks
 *
 * @phpstan-type WebhookEventType 'design.created'|'design.updated'|'design.deleted'|'render.completed'|'render.failed'|'social.post.published'|'social.post.failed'|'workflow.run.completed'|'workflow.run.failed'
 *
 * @phpstan-type WebhookSubscription array{
 *     id: string,
 *     url: string,
 *     events: list<WebhookEventType>,
 *     status: 'active'|'suspended'|'revoked',
 *     secretTail: string,
 *     failureCount: int,
 *     lastFiredAt: string|null,
 *     createdAt: string,
 *     updatedAt: string,
 * }
 *
 * @phpstan-type WebhookSubscriptionInput array{
 *     url: string,
 *     events: list<WebhookEventType>,
 * }
 *
 * @phpstan-type WebhookSubscriptionWithSecret array{
 *     subscription: WebhookSubscription,
 *     signingSecret: string,
 * }
 *
 * @phpstan-type WebhookSubscriptionPage array{
 *     subscriptions: list<WebhookSubscription>,
 *     pagination: Pagination,
 * }
 *
 * Body of every webhook delivery. `data` is a Design (`design.*`), a
 * RenderJob (`render.*`), a SocialPostEvent (`social.post.*`) or a
 * WorkflowRunEvent (`workflow.run.*`).
 * @phpstan-type WebhookEvent array{
 *     id: string,
 *     type: WebhookEventType,
 *     createdAt: string,
 *     data: array<string, mixed>,
 * }
 *
 * @phpstan-type WebhookTestDelivery array{
 *     id: string,
 *     eventType: WebhookEventType,
 *     createdAt: string,
 * }
 *
 * @phpstan-type WebhookTestResult array{
 *     delivery: WebhookTestDelivery,
 *     sample: WebhookEvent,
 * }
 */
final class Types
{
    /** Every webhook event type, in the API's order. */
    public const WEBHOOK_EVENT_TYPES = [
        'design.created',
        'design.updated',
        'design.deleted',
        'render.completed',
        'render.failed',
        'social.post.published',
        'social.post.failed',
        'workflow.run.completed',
        'workflow.run.failed',
    ];

    private function __construct()
    {
    }
}
