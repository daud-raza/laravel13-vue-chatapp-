import { ref } from 'vue';

/**
 * Composable for subscribing to a Laravel Echo private channel.
 *
 * @param {() => string} channelNameFn  - A function returning the channel name
 * @param {Record<string, Function>} events - Map of event name -> handler
 */
export function useEchoChannel(channelNameFn, events = {}) {
    const channel = ref(null);

    function subscribe() {
        if (!window.Echo) {
            console.warn('[Echo] Laravel Echo is not initialized.');
            return;
        }

        const channelName = channelNameFn();
        channel.value = window.Echo.private(channelName);

        Object.entries(events).forEach(([event, handler]) => {
            channel.value.listen('.' + event, handler);
        });
    }

    function unsubscribe() {
        if (!window.Echo || !channel.value) return;
        const channelName = channelNameFn();
        window.Echo.leave(channelName);
        channel.value = null;
    }

    return { channel, subscribe, unsubscribe };
}

/**
 * Composable for subscribing to a presence channel.
 */
export function usePresenceChannel(channelName, { here, joining, leaving } = {}) {
    const channel = ref(null);

    function subscribe() {
        if (!window.Echo) return;

        channel.value = window.Echo.join(channelName);

        if (here)    channel.value.here(here);
        if (joining) channel.value.joining(joining);
        if (leaving) channel.value.leaving(leaving);
    }

    function unsubscribe() {
        if (!window.Echo) return;
        window.Echo.leave(channelName);
        channel.value = null;
    }

    return { channel, subscribe, unsubscribe };
}
