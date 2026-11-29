# Robot Lambe Kumis MCP Server

MCP bridge integrated into the existing Laravel Robot Lambe Kumis repository. It shares the root Node.js dependencies with Laravel Vite; there is no separate MCP npm project or nested package manifest.

## Tools

- `upload_carousel_images`: accepts 2–10 base64 JPG/PNG/WEBP images and forwards them as multipart files to `POST /api/v1/media/batch`. Upload order is preserved.
- `get_media_library`: reads `GET /api/v1/media`.
- `create_buffer_draft`: calls `POST /api/v1/media/buffer-draft` with ordered media IDs and caption. This creates a draft only; publishing and scheduling are not performed.

## Install from the Laravel project root

Run these commands from the repository root (the same directory as Laravel's `artisan` and the root `package.json`):

```bash
npm install
npm run mcp:check
npm run build
```

Start the MCP HTTP process from that same root:

```bash
npm run mcp:start
```

The MCP entry point is `mcp-server/server.js`; dependencies are installed only once from the root package manifest.

## Environment

Set these variables in the server-side process environment (Plesk Node.js environment settings or a protected process manager). Never commit secrets:

- `MCP_AUTH_TOKEN`: unique random secret, at least 32 random bytes.
- `LK_API_BASE_URL=https://lk.usergw.web.id`
- `LK_MEDIA_API_TOKEN`: existing Laravel media API token.
- `HOST=127.0.0.1` (or the host required by the Plesk Node.js runtime).
- `PORT`: use the port assigned by Plesk when one is injected; otherwise the server defaults to 3100.
- `JSON_BODY_LIMIT=110mb` (optional).

The MCP token is distinct from `LK_MEDIA_API_TOKEN`. The Laravel token stays only in the MCP process environment and is sent to Laravel server-to-server.

## Plesk runtime

The Laravel application and MCP code live in the same Git repository and use the same root `npm install`. However, Laravel/PHP-FPM does not automatically run a persistent Node.js MCP HTTP process. Plesk must start `npm run mcp:start` as a Node.js application/process, ideally bound to localhost and exposed through HTTPS reverse proxy at a dedicated hostname such as `mcp.lk.usergw.web.id`. Do not expose the internal Node port publicly.

Health check: `GET /health`

MCP endpoint: `POST /mcp`

Every MCP request requires:

```
Authorization: Bearer <MCP_AUTH_TOKEN>
```

Use the public HTTPS endpoint URL `https://mcp.lk.usergw.web.id/mcp` (or the exact HTTPS path configured by the reverse proxy) when connecting an MCP client.

## Security and behavior

- Do not put either token in frontend code, prompts, Git, screenshots, or chat.
- Use HTTPS only.
- Restrict request body size at the reverse proxy to at least 110 MB if large carousel batches are expected.
- The upload tool caps each image at 15 MB and each batch at 90 MB.
- Laravel validates image content and dimensions.
- No tool publishes to Instagram. Buffer integration is explicitly draft-only.
- Review MCP tool permissions before enabling it in ChatGPT.
