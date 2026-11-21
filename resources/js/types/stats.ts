export interface StatsPeriod {
    kind: string;
    label: string;
    start: string;
    end: string;
    days: number;
}

export interface StatsControls {
    kinds: { value: string; label: string }[];
    kind: string;
    clarifiers: boolean;
    compare: boolean;
    canCompare: boolean;
    from: string;
    to: string;
    previousUrl: string | null;
    nextUrl: string | null;
    currentUrl: string | null;
}

export interface SuitCategory {
    key: string;
    label: string;
}

export interface SuitMonth {
    label: string;
    counts: Record<string, number>;
    total: number;
    /** The suit or suits with the most draws that month; empty when there were none. */
    dominant: string[];
}

export interface TestRow {
    key: string;
    label: string;
    observed: number;
    expected: number;
    difference: number;
    observedShare: number;
    expectedShare: number;
}

export type VerdictKey = 'too_few' | 'consistent' | 'unusual';

export interface ExpectedObservedResult {
    total: number;
    rows: TestRow[];
    chiSquare: number | null;
    degreesOfFreedom: number;
    pValue: number | null;
    verdict: VerdictKey;
    message: string;
}

export interface SuitCountsAnalysis {
    categories: SuitCategory[];
    months: SuitMonth[];
    totals: {
        counts: Record<string, number>;
        total: number;
        shares: Record<string, number>;
    };
    test: ExpectedObservedResult;
}

export interface ComparisonRow {
    key: string;
    label: string;
    current: number;
    previous: number;
    currentShare: number;
    previousShare: number;
    /** Change in share, in percentage points. */
    change: number;
}

export interface Comparison {
    period: StatsPeriod;
    total: number;
    rows: ComparisonRow[];
}

export interface StatsPageProps {
    period: StatsPeriod;
    controls: StatsControls;
    season: { definition: string; current: string };
    mode: string;
    suitCounts: SuitCountsAnalysis;
    comparison: Comparison | null;
}
