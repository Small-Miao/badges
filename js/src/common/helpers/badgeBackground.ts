// 只从已验证的色标生成 CSS，保持旧版纯色字段兼容。
export type Direction = 'solid' | 'H' | 'V';
export interface Background {
  direction: Direction;
  colors: string[];
}

const fallback = '#667EEA';

export function normalizeHex(value: unknown): string | null {
  if (typeof value !== 'string' || !/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(value)) return null;
  return (value.length === 4 ? value.replace(/[0-9a-f]/gi, '$&$&') : value).toUpperCase();
}

export function parseBackground(value: unknown): Background {
  if (typeof value === 'string' && /^[HV](?:\|#[0-9a-f]{6}){2,4}$/i.test(value)) {
    const [direction, ...colors] = value.toUpperCase().split('|');
    return { direction: direction as Direction, colors };
  }

  return { direction: 'solid', colors: [normalizeHex(value) || fallback] };
}

export function serializeBackground({ direction, colors }: Background): string | null {
  const stops = colors.map(normalizeHex);
  if (direction === 'solid') return stops[0] || null;
  if (!['H', 'V'].includes(direction) || stops.length < 2 || stops.length > 4 || stops.includes(null)) return null;
  return [direction, ...stops].join('|');
}

export function backgroundStyle(value: unknown) {
  const { direction, colors } = parseBackground(value);
  return {
    backgroundColor: colors[0],
    backgroundImage: direction === 'solid' ? 'none' : `linear-gradient(to ${direction === 'H' ? 'right' : 'bottom'}, ${colors.join(', ')})`,
  };
}

export function decorationStyle(value?: { backgroundColor?: string; iconColor?: string } | null) {
  if (!value || parseBackground(value.backgroundColor).direction === 'solid') return {};
  return { ...backgroundStyle(value.backgroundColor), color: normalizeHex(value.iconColor) || '#FFFFFF' };
}
