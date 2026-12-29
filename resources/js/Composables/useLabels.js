/** Turns an enum value such as "full_time" into "Full time". */
export const label = (value) => {
    const text = String(value ?? '').replaceAll('_', ' ');

    return text.charAt(0).toUpperCase() + text.slice(1);
};

/** "application.status_changed" becomes "Application status changed". */
export const actionLabel = (action) => label(action.replace('.', '_'));
