# Robot Lambe Kumis MCP Server

Remote MCP bridge for the existing Laravel LK Media Library and Buffer draft API.

## Tools

- `upload_carousel_images`: accepts 2–10 base64 JPG/PNG/WEBP images and forwards them as multipart files to `POST /api/v1/media/batch`. Upload order is preserved.
- `get_media_library`: reads `GET /api/v1/media`.
- `create_buffer_draft`: calls `POST /api/v1/media/buffer-draft` with ordered media IDs and caption. This creates a draft only; publishing and scheduling are not performed.

## Requirements

- Node.js 20.11+
- HTTPS reverse proxy to the Node process
- Existing Laravel API and storage working
- A separate long random `MCP_AUTH_TOKEN`

## Local setup

```bash
cd mcp-server
cp .env.example .env
npm install
```

Set the environment variables in the process manager or hosting panel. Do not commit `.env`.

Start:

```bash
npm start
```

Health check: `GET /health`

MCP endpoint: `POST /mcp`

Every MCP request requires:

```
Authorization: Bearer <MCP_AUTH_TOKEN>
```

The MCP token is distinct from `LK_MEDIA_API_TOKEN`. The Laravel token stays only in the MCP process environment and is sent to Laravel server-to-server.

## Plesk deployment

Create a separate Node.js application for this folder. Keep the Node process bound to localhost (default `127.0.0.1:3100`) and expose it only through an HTTPS reverse proxy at a dedicated hostname such as `mcp.lk.usergw.web.id`. Do not expose port 3100 publicly.

Configure these environment variables in Plesk Node.js settings:

- `MCP_AUTH_TOKEN`: generate a unique random secret (at least 32 random bytes).
- `LK_API_BASE_URL=https://lk.usergw.web.id`
- `LK_MEDIA_API_TOKEN`: existing Laravel media token.
- `HOST=127.0.0.1`
- `PORT=3100`

Use the actual port assigned by Plesk if it injects `PORT`. Install dependencies and restart the Node application.

## ChatGPT connection

Use the public HTTPS MCP endpoint URL `https://mcp.lk.usergw.web.id/mcp` (or the exact HTTPS path configured by the reverse proxy) and configure Bearer authentication with `MCP_AUTH_TOKEN`.

ChatGPT's ability to connect and use write tools depends on the account/workspace plan and permissions. On plans that only allow read/fetch access, the write tools may not be available. The server itself supports the three tools above.

## Security and behavior

- Do not put either token in frontend code, prompts, Git, screenshots, or chat.
- Use HTTPS only.
- Restrict request body size at the reverse proxy to at least 110 MB if large carousel batches are expected.
- The upload tool caps each image at 15 MB and each batch at 90 MB.
- The upload endpoint validates image content and dimensions in Laravel.
- No tool publishes to Instagram. Buffer integration is explicitly draft-only.
- Review the MCP tool list and permissions before enabling it in ChatGPT.
