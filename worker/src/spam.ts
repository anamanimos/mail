const EXECUTABLE_EXTENSIONS = [
  ".exe", ".bat", ".cmd", ".scr", ".pif", ".com",
  ".vbs", ".js", ".wsh", ".ps1",
];

export function hasDangerousAttachment(attachments: Array<{ filename?: string | null }>): string | null {
  for (const att of attachments) {
    const filename = (att.filename || "").toLowerCase();
    if (EXECUTABLE_EXTENSIONS.some((ext) => filename.endsWith(ext))) {
      return `executable attachment detected (${filename})`;
    }
  }
  return null;
}
