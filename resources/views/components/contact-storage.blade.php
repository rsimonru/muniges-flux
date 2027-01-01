@props([
    'storageKey',
    'event',
    'payloadKey' => null,
    'fields' => null,
])

@script
<script>
    (() => {
        const storageKey = @js($storageKey);
        const eventName = @js($event);
        const payloadKey = @js($payloadKey);
        const fields = @js($fields);

        try {
            const stored = JSON.parse(localStorage.getItem(storageKey));

            if (stored && typeof stored === 'object') {
                for (const field of (fields ?? Object.keys(stored))) {
                    if (typeof stored[field] === 'string' && ! $wire[field]) {
                        $wire[field] = stored[field];
                    }
                }
            }
        } catch (error) {
            console.error('Unable to restore contact details from local storage.', error);
        }

        $wire.$on(eventName, (payload) => {
            const data = payloadKey ? payload[payloadKey] : payload;

            try {
                localStorage.setItem(storageKey, JSON.stringify(data));
            } catch (error) {
                console.error('Unable to save contact details to local storage.', error);
            }
        });
    })();
</script>
@endscript
