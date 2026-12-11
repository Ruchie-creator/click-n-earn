export function normalizeTaskImageUrl(value: string | null | undefined): string {
  const raw = value?.trim() ?? "";
  if (!raw) return "";

  if (raw.startsWith("/task-images/uploads/")) {
    return `/api${raw}`;
  }

  if (typeof window === "undefined") return raw;

  try {
    const parsed = new URL(raw, window.location.origin);
    if (
      parsed.origin === window.location.origin &&
      parsed.pathname.startsWith("/task-images/uploads/")
    ) {
      return `/api${parsed.pathname}${parsed.search}${parsed.hash}`;
    }
  } catch {
    return raw;
  }

  return raw;
}
