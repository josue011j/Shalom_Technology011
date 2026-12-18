export const colors = {
  bg: '#f1f5f9',
  card: '#ffffff',
  text: '#0f172a',
  muted: '#64748b',
  border: '#e2e8f0',
  primary: '#0f766e',
  primaryDark: '#115e59',
  primarySoft: '#ccfbf1',
  accent: '#14b8a6',
  success: '#059669',
  warning: '#d97706',
  danger: '#e11d48',
  info: '#0284c7',
  white: '#ffffff',
};

export const tones = {
  sky: { bg: '#e0f2fe', text: '#0369a1' },
  amber: { bg: '#fef3c7', text: '#b45309' },
  emerald: { bg: '#d1fae5', text: '#047857' },
  slate: { bg: '#e2e8f0', text: '#334155' },
  rose: { bg: '#ffe4e6', text: '#be123c' },
  violet: { bg: '#ede9fe', text: '#6d28d9' },
  teal: { bg: '#ccfbf1', text: '#0f766e' },
};

export function toneOf(name) {
  return tones[name] || tones.slate;
}

export const radius = {
  sm: 8,
  md: 12,
  lg: 18,
  xl: 24,
};

export const shadow = {
  shadowColor: '#0f172a',
  shadowOpacity: 0.06,
  shadowRadius: 12,
  shadowOffset: { width: 0, height: 4 },
  elevation: 2,
};
