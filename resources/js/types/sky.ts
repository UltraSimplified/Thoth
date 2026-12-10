/** A moment in the sky's calendar: the local date, how it is written, and how many days away it is. */
export interface SkyDay {
    date: string;
    label: string;
    days: number;
}

/** What the sky is doing now, for the card on the Today screen. */
export interface SkyData {
    sun: {
        sign: string;
        degree: number;
        enters: SkyDay & { sign: string };
    };
    moon: { sign: string; degree: number };
    phase: {
        key: string;
        name: string;
        waxing: boolean;
        /** Percent of the disc that is lit. */
        illumination: number;
        /** Days into the lunation, on the mean rate. */
        age: number;
        /** Degrees the Moon is ahead of the Sun: 0 new, 90 first quarter, 180 full, 270 last quarter. */
        elongation: number;
    };
    next: { newMoon: SkyDay; fullMoon: SkyDay };
    /** The season today falls in, under the definition chosen in settings. */
    season: {
        /** The season's key, as "samhain". */
        key: string;
        name: string;
        /** The name with its year, as "Winter 2026/27". */
        label: string;
        /** The definition's name, as "Meteorological". */
        definition: string;
        /** The season's image: the member's own, or the standard one. */
        image: string;
        start: { date: string; label: string };
        end: { date: string; label: string };
        /** Which day of the season today is, counting the opening day as 1. */
        day: number;
        /** How many days the season runs. */
        length: number;
        next: SkyDay & { name: string };
    };
    cards: { role: string; name: string; title: string | null; url: string }[];
}
