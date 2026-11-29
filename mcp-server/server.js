import express from "express";
import { timingSafeEqual } from "node:crypto";
import { dirname, resolve } from "node:path";
import { fileURLToPath } from "node:url";
import dotenv from "dotenv";
import { McpServer } from "@modelcontextprotocol/sdk/server/mcp.js";
import { StreamableHTTPServerTransport } from "@modelcontextprotocol/sdk/server/streamableHttp.js";
import { z } from "zod";

// MCP and Laravel share the same root .env; no second secret file is required.
const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), "..");
dotenv.config({ path: resolve(projectRoot, ".env"), quiet: true });

const required = ["MCP_AUTH_TOKEN", "LK_API_BASE_URL", "LK_MEDIA_API_TOKEN"];
for (const key of required) {
  if (!process.env[key]) throw new Error(`Missing required environment variable: ${key}`);
}

const app = express();
app.disable("x-powered-by");
app.use(express.json({ limit: process.env.JSON_BODY_LIMIT || "110mb" }));

const apiBase = process.env.LK_API_BASE_URL.replace(/\/$/, "");
const mediaToken = process.env.LK_MEDIA_API_TOKEN;
const authToken = process.env.MCP_AUTH_TOKEN;

function safeTokenEqual(a, b) {
  const left = Buffer.from(String(a));
  const right = Buffer.from(String(b));
  return left.length === right.length && timingSafeEqual(left, right);
}

function authenticate(req, res, next) {
  const header = req.get("authorization") || "";
  const match = header.match(/^Bearer\s+(.+)$/i);
  if (!match || !safeTokenEqual(match[1], authToken)) {
    return res.status(401).json({ error: "Unauthorized" });
  }
  next();
}

async function laravelRequest(path, options = {}) {
  const response = await fetch(`${apiBase}${path}`, {
    ...options,
    headers: {
      Accept: "application/json",
      "X-LK-Media-Token": mediaToken,
      ...(options.headers || {}),
    },
    signal: AbortSignal.timeout(60000),
  });

  const payload = await response.json().catch(() => ({}));
  if (!response.ok) {
    const message = payload.message || `Laravel API returned HTTP ${response.status}`;
    throw new Error(message);
  }
  return payload;
}

function toolError(error) {
  return {
    isError: true,
    content: [{ type: "text", text: error instanceof Error ? error.message : "Unknown error" }],
  };
}

function createMcpServer() {
  const server = new McpServer(
    { name: "robot-lambe-kumis", version: "1.0.0" },
    { capabilities: { tools: {} } }
  );

  server.registerTool(
    "upload_carousel_images",
    {
      title: "Upload carousel images to LK Media Library",
      description: "Upload 2–10 approved carousel images to the private LK Media API. Supply each image as base64 without a data-URL prefix. Upload order is preserved. This only stores media; it does not create or publish a post.",
      inputSchema: {
        images: z.array(z.object({
          filename: z.string().min(1).max(180),
          mime_type: z.enum(["image/jpeg", "image/png", "image/webp"]),
          base64_data: z.string().min(1),
          alt_text: z.string().max(500).optional(),
        })).min(2).max(10),
        collection: z.string().regex(/^[A-Za-z0-9_-]{1,80}$/).default("lambe-kumis"),
      },
    },
    async ({ images, collection }) => {
      try {
        const form = new FormData();
        form.append("collection", collection);
        let totalBytes = 0;
        for (const [index, image] of images.entries()) {
          const buffer = Buffer.from(image.base64_data.replace(/^data:[^;]+;base64,/, ""), "base64");
          if (!buffer.length) throw new Error(`Image ${index + 1} has invalid base64 data.`);
          if (buffer.length > 15 * 1024 * 1024) throw new Error(`Image ${index + 1} exceeds 15 MB.`);
          totalBytes += buffer.length;
          if (totalBytes > 90 * 1024 * 1024) throw new Error("Combined image size exceeds 90 MB.");
          const blob = new Blob([buffer], { type: image.mime_type });
          form.append("files[]", blob, image.filename);
          if (image.alt_text) form.append(`alt_texts[${index}]`, image.alt_text);
        }
        const result = await laravelRequest("/api/v1/media/batch", { method: "POST", body: form });
        return { content: [{ type: "text", text: JSON.stringify(result, null, 2) }], structuredContent: result };
      } catch (error) {
        return toolError(error);
      }
    }
  );

  server.registerTool(
    "get_media_library",
    {
      title: "List LK Media Library",
      description: "List stored media records and their public HTTPS URLs. Read-only.",
      inputSchema: {
        collection: z.string().max(80).optional(),
        per_page: z.number().int().min(1).max(100).default(30),
        page: z.number().int().min(1).default(1),
      },
    },
    async ({ collection, per_page, page }) => {
      try {
        const query = new URLSearchParams({ per_page: String(per_page), page: String(page) });
        if (collection) query.set("collection", collection);
        const result = await laravelRequest(`/api/v1/media?${query.toString()}`);
        return { content: [{ type: "text", text: JSON.stringify(result, null, 2) }], structuredContent: result };
      } catch (error) {
        return toolError(error);
      }
    }
  );

  server.registerTool(
    "create_buffer_draft",
    {
      title: "Create Instagram carousel draft in Buffer",
      description: "Create a Buffer draft from 2–10 existing LK Media Library IDs and an approved caption. This endpoint saves as a draft only; it never schedules or publishes.",
      inputSchema: {
        media_ids: z.array(z.string().uuid()).min(2).max(10),
        text: z.string().min(1).max(2200),
      },
    },
    async ({ media_ids, text: caption }) => {
      try {
        const result = await laravelRequest("/api/v1/media/buffer-draft", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ media_ids, text: caption }),
        });
        return { content: [{ type: "text", text: JSON.stringify(result, null, 2) }], structuredContent: result };
      } catch (error) {
        return toolError(error);
      }
    }
  );

  return server;
}

app.get("/health", (_req, res) => res.json({ ok: true, service: "robot-lambe-kumis-mcp" }));

app.post("/mcp", authenticate, async (req, res) => {
  const server = createMcpServer();
  const transport = new StreamableHTTPServerTransport({
    sessionIdGenerator: undefined,
    enableJsonResponse: true,
  });
  res.on("close", () => {
    void transport.close();
    void server.close();
  });
  try {
    await server.connect(transport);
    await transport.handleRequest(req, res, req.body);
  } catch (error) {
    console.error("MCP request failed:", error instanceof Error ? error.message : "unknown error");
    if (!res.headersSent) res.status(500).json({ error: "MCP request failed" });
  }
});

app.get("/mcp", authenticate, (_req, res) => {
  res.set("Allow", "POST").status(405).json({ error: "Method Not Allowed" });
});
app.delete("/mcp", authenticate, (_req, res) => {
  res.set("Allow", "POST").status(405).json({ error: "Method Not Allowed" });
});

const port = Number(process.env.PORT || 3100);
const host = process.env.HOST || "127.0.0.1";
app.listen(port, host, () => {
  console.log(`Robot Lambe Kumis MCP listening on http://${host}:${port}`);
});
