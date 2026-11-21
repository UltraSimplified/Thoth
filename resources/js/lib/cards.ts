import type { CardData, CardDraws } from '@/types/deck';

export function capitalise(value: string): string {
    return value.charAt(0).toUpperCase() + value.slice(1);
}

/** The roles a card can be drawn in. */
export type DrawRole = 'main' | 'jumper' | 'clarifier';

const ROLE_PHRASES: Record<DrawRole, string> = {
    main: 'the main card',
    jumper: 'a jumper',
    clarifier: 'a clarifier',
};

function times(count: number): string {
    return `${count} ${count === 1 ? 'time' : 'times'}`;
}

/** Every draw of the card, whatever its role. */
export function totalDraws(draws: CardDraws): number {
    return draws.main + draws.jumper + draws.clarifier;
}

/**
 * The draw count in words. For one role: "Drawn 3 times as a jumper". For "all": "Drawn 6 times: 4 as the main
 * card, 1 as a jumper, 1 as a clarifier", leaving out roles it has never held.
 */
export function drawsLabel(draws: CardDraws, role: DrawRole | 'all'): string {
    if (role !== 'all') {
        return draws[role] === 0
            ? `Never drawn as ${ROLE_PHRASES[role]}`
            : `Drawn ${times(draws[role])} as ${ROLE_PHRASES[role]}`;
    }

    const total = totalDraws(draws);

    if (total === 0) {
        return 'Never drawn';
    }

    const roles = (Object.keys(ROLE_PHRASES) as DrawRole[])
        .filter((held) => draws[held] > 0)
        .map((held) => `${draws[held]} as ${ROLE_PHRASES[held]}`);

    return `Drawn ${times(total)}: ${roles.join(', ')}`;
}

/** Court domains open at 21 degrees of their first sign and close at 20 degrees of the next. */
export function zodiacSpanLabel(span: { from: string; to: string }): string {
    return `21° ${span.from} to 20° ${span.to}`;
}

/**
 * Whether a card matches the picker's search. Every word must match: a number matches the card number
 * exactly ("5 wands" is the five of wands), a Roman numeral matches majors exactly, and any other word
 * matches part of the name, title, rank or suit.
 */
export function matchesCardQuery(card: CardData, query: string): boolean {
    const words = query.trim().toLowerCase().split(/\s+/).filter(Boolean);

    if (words.length === 0) {
        return true;
    }

    const text = [
        card.name,
        card.title,
        card.rank,
        card.suitLabel,
        card.world,
        card.quadrant,
    ]
        .filter((part): part is string => part !== null)
        .join(' ')
        .toLowerCase();

    return words.every((word) => {
        if (/^\d+$/.test(word)) {
            return card.number === Number(word);
        }

        if (card.roman !== null && word === card.roman.toLowerCase()) {
            return true;
        }

        return text.includes(word);
    });
}
