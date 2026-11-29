import { nextTick, onUnmounted, ref, watch, watchEffect } from 'vue';

/**
 * @param {object} options
 * @param {import('vue').Ref<boolean>} options.enabled
 * @param {import('vue').Ref<boolean>} options.hasMore
 * @param {import('vue').Ref<boolean>} options.loading
 * @param {() => void | Promise<void>} options.onLoadMore
 */
export function useInfiniteScroll({ enabled, hasMore, loading, onLoadMore }) {
    const sentinel = ref(null);
    let observer = null;
    let requestPending = false;

    function disconnect() {
        observer?.disconnect();
        observer = null;
    }

    watchEffect((onCleanup) => {
        disconnect();

        if (! enabled.value || ! sentinel.value) {
            return;
        }

        observer = new IntersectionObserver(
            (entries) => {
                const entry = entries[0];

                if (! entry?.isIntersecting || requestPending || loading.value || ! hasMore.value) {
                    return;
                }

                requestPending = true;
                Promise.resolve(onLoadMore()).finally(() => {
                    requestPending = false;
                    // If the sentinel stayed in view, IntersectionObserver may not
                    // fire again after the appended rows move it. Recheck after render.
                    nextTick(() => {
                        const rect = sentinel.value?.getBoundingClientRect();
                        if (rect && rect.top <= window.innerHeight + 240 && hasMore.value && ! loading.value) {
                            onLoadMore();
                        }
                    });
                });
            },
            { root: null, rootMargin: '240px 0px', threshold: 0 },
        );

        observer.observe(sentinel.value);
        onCleanup(disconnect);
    });

    watch([loading, hasMore], async ([isLoading, more]) => {
        if (isLoading || ! more) return;
        await nextTick();
        const rect = sentinel.value?.getBoundingClientRect();
        if (rect && rect.top <= window.innerHeight + 240 && ! requestPending) {
            requestPending = true;
            Promise.resolve(onLoadMore()).finally(() => { requestPending = false; });
        }
    });

    onUnmounted(disconnect);

    return { sentinel };
}
