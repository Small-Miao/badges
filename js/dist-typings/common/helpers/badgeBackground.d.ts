export type Direction = 'solid' | 'H' | 'V';
export interface Background {
    direction: Direction;
    colors: string[];
}
export declare function normalizeHex(value: unknown): string | null;
export declare function parseBackground(value: unknown): Background;
export declare function serializeBackground({ direction, colors }: Background): string | null;
export declare function backgroundStyle(value: unknown): {
    backgroundColor: string;
    backgroundImage: string;
};
export declare function decorationStyle(value?: {
    backgroundColor?: string;
    iconColor?: string;
} | null): {};
