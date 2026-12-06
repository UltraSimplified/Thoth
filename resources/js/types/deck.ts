import type { DaySpread } from '@/types/spreads';

export type Suit = 'wands' | 'cups' | 'swords' | 'disks';

/** How often a card has been drawn, all time, in each role. */
export interface CardDraws {
    main: number;
    jumper: number;
    clarifier: number;
}

export interface CardData {
    id: number;
    slug: string;
    name: string;
    title: string | null;
    arcana: 'major' | 'minor';
    suit: Suit | null;
    suitLabel: string | null;
    world: string | null;
    rank: string | null;
    number: number;
    roman: string | null;
    element: string | null;
    subElement: string | null;
    hebrewLetter: string | null;
    planet: string | null;
    sign: string | null;
    decan: number | null;
    zodiacSpan: { from: string; to: string } | null;
    quadrant: string | null;
    sephira: string | null;
    sephiraLabel: string | null;
    treePath: number | null;
    thothreadingsUrl: string;
    personalNote: string | null;
    imageUrl: string;
    thumbnailUrl: string;
    birthRoles: string[];
    draws: CardDraws;
}

/** Nodes are sephira keys such as "binah"; paths are path numbers 11 to 32. */
export interface TreeHighlights {
    nodes: string[];
    paths: number[];
}

/** One highlighted element on the tree, named for the text key beside it. */
export interface TreeElement {
    role: 'main' | 'jumper' | 'clarifier' | 'birth';
    label: string;
    card: string;
    sephira: string | null;
    path: number | null;
}

export interface ReadingData {
    question: string | null;
    interpretationNotes: string | null;
    card: CardData;
    jumpers: CardData[];
    clarifiers: CardData[];
}

export interface DayData {
    id: number;
    eventNote: string | null;
    outcomeNote: string | null;
    resonated: boolean | null;
    themes: string[];
    reading: ReadingData | null;
}

export interface DayPageProps {
    date: string;
    dateLabel: string;
    isToday: boolean;
    day: DayData | null;
    locks: {
        morning: boolean;
        morningUntil: string;
    };
    cards: CardData[];
    themeNames: string[];
    tree: {
        main: TreeHighlights;
        jumpers: TreeHighlights;
        clarifiers: TreeHighlights;
        birth: TreeHighlights;
        elements: TreeElement[];
    };
    journalUrl: string;
    showJournalReminder: boolean;
    /** The Celtic Cross spreads laid on the date, in the order they were started. */
    spreads: DaySpread[];
}

export interface Appearance {
    date: string;
    dateLabel: string;
    role: 'main' | 'jumper' | 'clarifier';
    question: string | null;
    eventNote: string | null;
    /** The start of the reading's interpretation notes, for a main-card appearance. */
    interpretation: string | null;
    url: string;
    journalUrl: string;
}

export type TreePosition =
    | {
          kind: 'sephira';
          sephira: string;
          label: string;
          number: number;
          pillar: string;
          triad: string;
      }
    | {
          kind: 'path';
          number: number;
          letter: string;
          from: string;
          to: string;
      };
