# Changelog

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
