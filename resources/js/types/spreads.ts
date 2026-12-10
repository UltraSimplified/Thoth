import type { CardData, Suit } from '@/types/deck';

/** How a card's neighbours affect it by element. */
export type DignityName = 'strengthened' | 'weakened' | 'mixed';

/** A card as an interpretation keeps it: enough to name it and find it in the deck. */
export interface SpreadCardRef {
    id: number;
    slug: string;
    name: string;
}

export interface InterpretationLine {
    position: number;
    label: string;
    card: SpreadCardRef;
    /** The sentence that opens the line, such as "Helping or hindering it is Five of Wands." */
    opening: string;
    meaning: string | null;
    /** Whether the meaning is the member's own card note or the card's drafted meaning. */
    meaningSource: 'note' | 'drafted';
    dignity: DignityName | null;
    dignityNote: string | null;
}

export interface SpreadInterpretation {
    lines: InterpretationLine[];
    summary: {
        /** Opens from the significator's meaning; null for a spread laid without a starting card. */
        opening: string | null;
        significator: SpreadCardRef | null;
        leadingSuits: Suit[];
        lean: string | null;
        majors: number;
        /** Sentences for any count of Majors or of one suit that chance rarely gives. */
        balance: string[];
    };
}

export interface SpreadPosition {
    position: number;
    label: string;
    /** The position's traditional name in Waite's layout, such as "Crosses". */
    waiteName: string;
    card: CardData | null;
    ringsTrue: boolean | null;
}

export interface SpreadData {
    id: number;
    date: string;
    dateLabel: string;
    /** The time the spread was started, such as "09:30". */
    startedAt: string;
    dayUrl: string;
    question: string | null;
    reflection: string | null;
    complete: boolean;
    /** The first empty position, lit for the next card, or null once all ten are filled. */
    nextPosition: number | null;
    /** The card the spread was laid on, or null for one laid without a starting card. */
    significator: CardData | null;
    positions: SpreadPosition[];
    interpretation: SpreadInterpretation | null;
}

export interface SpreadListEntry {
    id: number;
    url: string;
    date: string;
    dateLabel: string;
    startedAt: string;
    question: string | null;
    significator: Pick<
        CardData,
        'id' | 'slug' | 'name' | 'title' | 'imageUrl' | 'thumbnailUrl'
    > | null;
    /** The card in position 1 once it is placed, shown in the list for a spread laid without a starting card. */
    firstCard: Pick<
        CardData,
        'id' | 'slug' | 'name' | 'title' | 'imageUrl' | 'thumbnailUrl'
    > | null;
    /** How many of the ten positions are filled. */
    placed: number;
    complete: boolean;
}

/** A spread as the Today screen and the day page list it. */
export interface DaySpread {
    id: number;
    url: string;
    startedAt: string;
    question: string | null;
    significatorName: string | null;
    complete: boolean;
}
