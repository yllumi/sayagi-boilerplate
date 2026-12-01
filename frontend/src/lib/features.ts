/**
 * Minimal feature-flag helper. Flags come from GET /api/features so the
 * backend env remains the single source of truth.
 */
export type FeatureFlags = Record<string, boolean>

export function isFeatureEnabled(flags: FeatureFlags | null, feature: string): boolean {
  return flags?.[feature] === true
}
