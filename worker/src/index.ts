import PostalMime from "postal-mime";
import { sha256Hex, signWebhookPayload } from "./hmac";
import { hasDangerousAttachment } from "./spam";
import type { Env, IngestAttachment, IngestPayload, OutboxRow } from "./types";

const DEFAULT_MAX_ATTACHMENT_BYTES = 5 * 1024 * 1024;
const BATCH_LIMIT = 20;

export default {
  async email(
    message: ForwardableEmailMessage,
    env: Env,
    _ctx: ExecutionContext,
  ): Promise<void> {
    const rawArrayBuffer = await new Response(message.raw).arrayBuffer();
    const rawBytes = new Uint8Array(rawArrayBuffer);

    let parsed: Awaited<ReturnType<typeof PostalMime.parse>>;
    try {
      parsed = await PostalMime.parse(rawBytes);
    } catch (err) {
      console.error("[email] failed to parse MIME:", err);
      return;
    }

    const rawAttachments = Array.isArray(parsed.attachments) ? parsed.attachments : [];
    const spamReason = hasDangerousAttachment(rawAttachments);
    if (spamReason) {
      console.log(`[email] dropped spam from ${message.from}: ${spamReason}`);
      return;
    }

    const messageId =
      typeof parsed.messageId === "string" && parsed.messageId.trim() !== ""
        ? parsed.messageId.trim()
        : `fallback-${crypto.randomUUID()}`;

    const to = message.to.trim().toLowerCase();
    const idempotencyKey = await sha256Hex(`${messageId}|${to}`);

    const maxBytes = Number(env.MAX_ATTACHMENT_BYTES || DEFAULT_MAX_ATTACHMENT_BYTES);
    const attachments: IngestAttachment[] = [];
    for (const att of rawAttachments) {
      const contentBytes = toUint8Array(att.content);
      if (contentBytes.byteLength > maxBytes) {
        console.warn(`[email] skipped oversized attachment ${att.filename ?? "unnamed"} (${contentBytes.byteLength} bytes)`);
        continue;
      }
      attachments.push({
        filename: att.filename || "attachment.bin",
        mimeType: att.mimeType || "application/octet-stream",
        size: contentBytes.byteLength,
        contentBase64: uint8ToBase64(contentBytes),
      });
    }

    const payload: IngestPayload = {
      idempotencyKey,
      to,
      from: message.from,
      subject: typeof parsed.subject === "string" ? parsed.subject : "",
      receivedAt: new Date().toISOString(),
      messageId,
      text: typeof parsed.text === "string" ? parsed.text : "",
      html: typeof parsed.html === "string" ? parsed.html : "",
      rawSize: rawBytes.byteLength,
      attachments,
    };

    const payloadJson = JSON.stringify(payload);
    const nowMs = Date.now();

    await env.OUTBOX_DB.prepare(
      `INSERT OR IGNORE INTO outbox_emails (idempotency_key, to_addr, payload_json, attempts, next_retry_at_ms, created_at_ms)
       VALUES (?, ?, ?, 0, ?, ?)`,
    )
      .bind(idempotencyKey, to, payloadJson, nowMs, nowMs)
      .run();

    await deliverOutboxItem(env, idempotencyKey, payloadJson, 0);
  },

  async scheduled(
    _controller: ScheduledController,
    env: Env,
    ctx: ExecutionContext,
  ): Promise<void> {
    ctx.waitUntil(flushOutbox(env));
  },
} satisfies ExportedHandler<Env>;

async function flushOutbox(env: Env): Promise<void> {
  const nowMs = Date.now();
  const { results } = await env.OUTBOX_DB.prepare(
    `SELECT id, idempotency_key, payload_json, attempts
     FROM outbox_emails
     WHERE next_retry_at_ms <= ?
     ORDER BY next_retry_at_ms ASC, id ASC
     LIMIT ?`,
  )
    .bind(nowMs, BATCH_LIMIT)
    .all<Pick<OutboxRow, "id" | "idempotency_key" | "payload_json" | "attempts">>();

  for (const row of results) {
    await deliverOutboxItem(env, row.idempotency_key, row.payload_json, row.attempts);
  }
}

async function deliverOutboxItem(
  env: Env,
  idempotencyKey: string,
  payloadJson: string,
  currentAttempts: number,
): Promise<void> {
  const timestampSec = Math.floor(Date.now() / 1000).toString();
  const signature = await signWebhookPayload(env.INGEST_HMAC_SECRET, timestampSec, payloadJson);

  try {
    const res = await fetch(env.INGEST_URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-Timestamp": timestampSec,
        "X-Signature": signature,
        "X-Idempotency-Key": idempotencyKey,
      },
      body: payloadJson,
    });

    if (res.ok) {
      await env.OUTBOX_DB.prepare(`DELETE FROM outbox_emails WHERE idempotency_key = ?`)
        .bind(idempotencyKey)
        .run();
      return;
    }

    const errText = `HTTP ${res.status}: ${(await res.text()).slice(0, 200)}`;
    await scheduleRetry(env, idempotencyKey, currentAttempts + 1, errText);
  } catch (err) {
    const errText = err instanceof Error ? err.message.slice(0, 200) : "Unknown fetch error";
    await scheduleRetry(env, idempotencyKey, currentAttempts + 1, errText);
  }
}

async function scheduleRetry(
  env: Env,
  idempotencyKey: string,
  nextAttempts: number,
  lastError: string,
): Promise<void> {
  // Exponential backoff capped at 30 minutes
  const delayMs = Math.min(30 * 60_000, Math.pow(2, Math.min(nextAttempts, 10)) * 15_000);
  const nextRetryAtMs = Date.now() + delayMs;

  await env.OUTBOX_DB.prepare(
    `UPDATE outbox_emails
     SET attempts = ?, next_retry_at_ms = ?, last_error = ?
     WHERE idempotency_key = ?`,
  )
    .bind(nextAttempts, nextRetryAtMs, lastError, idempotencyKey)
    .run();
}

function toUint8Array(content: string | ArrayBuffer | ArrayBufferView): Uint8Array {
  if (typeof content === "string") {
    return new TextEncoder().encode(content);
  }
  if (content instanceof ArrayBuffer) {
    return new Uint8Array(content);
  }
  return new Uint8Array(content.buffer, content.byteOffset, content.byteLength);
}

function uint8ToBase64(bytes: Uint8Array): string {
  let binary = "";
  const chunkSize = 0x8000;
  for (let i = 0; i < bytes.length; i += chunkSize) {
    const chunk = bytes.subarray(i, i + chunkSize);
    binary += String.fromCharCode(...chunk);
  }
  return btoa(binary);
}
