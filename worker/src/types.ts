export interface Env {
  OUTBOX_DB: D1Database;
  INGEST_URL: string;
  INGEST_HMAC_SECRET: string;
  MAX_ATTACHMENT_BYTES?: string;
}

export interface IngestAttachment {
  filename: string;
  mimeType: string;
  size: number;
  contentBase64: string;
}

export interface IngestPayload {
  idempotencyKey: string;
  to: string;
  from: string;
  subject: string;
  receivedAt: string;
  messageId: string;
  text: string;
  html: string;
  rawSize: number;
  attachments: IngestAttachment[];
}

export interface OutboxRow {
  id: number;
  idempotency_key: string;
  to_addr: string;
  payload_json: string;
  attempts: number;
  next_retry_at_ms: number;
  last_error: string | null;
  created_at_ms: number;
}
