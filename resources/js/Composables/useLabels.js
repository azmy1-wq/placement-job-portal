/** Turns an enum value such as "full_time" into "Full time". */
export const label = (value) => {
    const text = String(value ?? '').replaceAll('_', ' ');

    return text.charAt(0).toUpperCase() + text.slice(1);
};
