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
    cards: { role: string; name: string; title: string | null; url: string }[];
}
