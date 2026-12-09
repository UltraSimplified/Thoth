/*
 * Plain-language readings for the sky card. They are a short summary of the usual astrological associations
 * of each phase and sign, not a doctrine: change the wording to suit.
 */

export interface PhaseInfo {
    meaning: string;
}

export const PHASE_INFO: Record<string, PhaseInfo> = {
    new_moon: {
        meaning:
            'A dark sky and a blank page. A time for quiet beginnings and setting intentions.',
    },
    waxing_crescent: {
        meaning:
            'The first light. Intentions start to take shape: take the first small steps.',
    },
    first_quarter: {
        meaning:
            'Half the disc lit and rising. Tension and decision: act on what you began.',
    },
    waxing_gibbous: {
        meaning: 'Nearly full. Refine, adjust and build towards the peak.',
    },
    full_moon: {
        meaning:
            'Fullness and illumination. What was begun comes to light, and feelings run high.',
    },
    waning_gibbous: {
        meaning:
            'Past the peak. A time to share, give thanks and pass on what you have learned.',
    },
    last_quarter: {
        meaning:
            'Half the disc lit and fading. Release what no longer serves and rebalance.',
    },
    waning_crescent: {
        meaning:
            'The last sliver. Rest, reflect and let go before the new cycle.',
    },
};

export interface SignInfo {
    element: string;
    modality: string;
    /** What the Sun passing through the sign is about. */
    sun: string;
    /** What the Moon passing through the sign colours. */
    moon: string;
}

export const SIGN_INFO: Record<string, SignInfo> = {
    Aries: {
        element: 'Fire',
        modality: 'cardinal',
        sun: 'Initiative, courage and a fresh start: a season of pushing forward.',
        moon: 'Feelings run quick and direct: impulsive, restless and eager to act.',
    },
    Taurus: {
        element: 'Earth',
        modality: 'fixed',
        sun: 'Steadiness, pleasure and patience: a season of building what lasts.',
        moon: 'Calm, sensual and comfort-seeking: feelings want security and routine.',
    },
    Gemini: {
        element: 'Air',
        modality: 'mutable',
        sun: 'Curiosity, talk and connection: a season of ideas and exchange.',
        moon: 'Restless, chatty and curious: the mind leads the feelings.',
    },
    Cancer: {
        element: 'Water',
        modality: 'cardinal',
        sun: 'Home, family and protection: a season of nurturing and memory.',
        moon: 'At home here: feelings run deep, tender and protective.',
    },
    Leo: {
        element: 'Fire',
        modality: 'fixed',
        sun: 'Warmth, creativity and generosity: a season of the heart and its display.',
        moon: 'Warm, proud and dramatic: feelings want to be seen and appreciated.',
    },
    Virgo: {
        element: 'Earth',
        modality: 'mutable',
        sun: 'Order, service and detail: a season of work done well.',
        moon: 'Practical and watchful: feelings are tested through usefulness and detail.',
    },
    Libra: {
        element: 'Air',
        modality: 'cardinal',
        sun: 'Balance, partnership and fairness: a season of relating.',
        moon: 'Gentle and sociable: harmony matters, and indecision can creep in.',
    },
    Scorpio: {
        element: 'Water',
        modality: 'fixed',
        sun: 'Depth, intensity and transformation: a season of what lies beneath.',
        moon: 'Intense and private: feelings run deep and hold on.',
    },
    Sagittarius: {
        element: 'Fire',
        modality: 'mutable',
        sun: 'Freedom, meaning and the long view: a season of search and belief.',
        moon: 'Optimistic and restless: feelings want space, humour and adventure.',
    },
    Capricorn: {
        element: 'Earth',
        modality: 'cardinal',
        sun: 'Discipline, ambition and structure: a season of climbing steadily.',
        moon: 'Reserved and dutiful: feelings are managed and put to work.',
    },
    Aquarius: {
        element: 'Air',
        modality: 'fixed',
        sun: 'Independence, ideas and community: a season looking to the future.',
        moon: 'Cool, detached and original: feelings are thought through first.',
    },
    Pisces: {
        element: 'Water',
        modality: 'mutable',
        sun: 'Dreams, compassion and dissolving boundaries: a season of imagination.',
        moon: 'Soft and porous: feelings merge with other people and with dreams.',
    },
};

export interface SeasonInfo {
    meaning: string;
}

/**
 * A line for each season, under all three definitions. The Celtic seasons are named for the fire festival that
 * opens them.
 */
export const SEASON_INFO: Record<string, SeasonInfo> = {
    Spring: {
        meaning:
            'Light outpaces the dark and growth quickens. A time to sow, start and stretch.',
    },
    Summer: {
        meaning:
            'Long days and full growth. Tend what is flourishing and enjoy it while it lasts.',
    },
    Autumn: {
        meaning:
            'The harvest comes in as the light shortens. Gather, take stock and let go of what is spent.',
    },
    Winter: {
        meaning:
            'The longest nights, and then the slow return of the light. Rest, conserve and plan quietly.',
    },
    Imbolc: {
        meaning:
            "Brigid's season: the first stirrings under the frost. Clear out, kindle a small flame and get ready.",
    },
    Beltane: {
        meaning:
            'The bright half of the year opens with fire and blossom. A time of vitality, desire and joining.',
    },
    Lughnasadh: {
        meaning:
            "Lugh's season and the first harvest. Gather the first fruits, give thanks and test your skill.",
    },
    Samhain: {
        meaning:
            'The dark half of the year opens and the veil is said to thin. Remember what has ended and turn inward.',
    },
};

/** "today", "tomorrow" or "in 4 days". */
export function inDays(days: number): string {
    if (days <= 0) {
        return 'today';
    }

    return days === 1 ? 'tomorrow' : `in ${days} days`;
}
