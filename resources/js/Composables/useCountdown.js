import { computed, onMounted, onUnmounted, ref } from 'vue';

const MINUTE = 60;
const HOUR = 60 * MINUTE;
const DAY = 24 * HOUR;

const plural = (count, unit) => `${count} ${unit}${count === 1 ? '' : 's'}`;

/** The two largest units: "3 days 4 hours", "2 hours 5 minutes", then "4 minutes 10 seconds". */
export const describeRemaining = (seconds) => {
    if (seconds >= DAY) {
        return `${plural(Math.floor(seconds / DAY), 'day')} ${plural(Math.floor((seconds % DAY) / HOUR), 'hour')}`;
    }

    if (seconds >= HOUR) {
        return `${plural(Math.floor(seconds / HOUR), 'hour')} ${plural(Math.floor((seconds % HOUR) / MINUTE), 'minute')}`;
    }

    return `${plural(Math.floor(seconds / MINUTE), 'minute')} ${plural(seconds % MINUTE, 'second')}`;
};

/**
 * Seconds left before an ISO date. `onEnd` runs once, if the deadline passes while the page is open.
 */
export const useCountdown = (deadline, onEnd) => {
    const secondsLeft = () =>
        Math.max(0, Math.ceil((new Date(deadline) - Date.now()) / 1000));

    const remaining = ref(deadline ? secondsLeft() : 0);
    let timer = null;

    const tick = () => {
        remaining.value = secondsLeft();

        if (remaining.value === 0) {
            clearInterval(timer);
            onEnd();
        }
    };

    onMounted(() => {
        if (remaining.value > 0) {
            timer = setInterval(tick, 1000);
        }
    });

    onUnmounted(() => clearInterval(timer));

    return {
        remaining,
        text: computed(() => describeRemaining(remaining.value)),
        isUrgent: computed(() => remaining.value < 3 * DAY),
    };
};
