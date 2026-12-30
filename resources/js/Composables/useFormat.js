export const formatDate = (iso) =>
    new Date(iso).toLocaleDateString('en', { dateStyle: 'medium' });

export const formatDateTime = (iso) =>
    new Date(iso).toLocaleString('en', { dateStyle: 'medium', timeStyle: 'short' });

/** "USD 30,000 – 40,000", "From USD 30,000", "Up to USD 40,000", or an empty string. */
export const formatSalary = ({ salary_min: min, salary_max: max, currency }) => {
    const amount = (value) => value.toLocaleString('en');

    if (min !== null && max !== null) {
        return min === max
            ? `${currency} ${amount(min)}`
            : `${currency} ${amount(min)} – ${amount(max)}`;
    }

    if (min !== null) {
        return `From ${currency} ${amount(min)}`;
    }

    return max !== null ? `Up to ${currency} ${amount(max)}` : '';
};
