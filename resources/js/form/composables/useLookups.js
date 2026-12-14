import { ref, computed } from 'vue';

/**
 * Fetches the choices from liegenschaften and exposes them as
 * a reactive map.
 *
 * If the fetch fails the form MUST refuse to render dropdowns and show an
 * error state instead — never fall back to bundled stale data.
 */
export function useLookups(url) {
	const lookups = ref(null);
	const loading = ref(false);
	const error = ref(null);

	async function load() {
		if (loading.value) return;
		loading.value = true;
		error.value = null;

		try {
			const response = await fetch(url, {
				credentials: 'omit',
				headers: { Accept: 'application/json' },
			});

			if (!response.ok) {
				throw new Error(`Lookups fetch failed: ${response.status}`);
			}

			lookups.value = await response.json();
		} catch (e) {
			error.value = e;
			lookups.value = null;
			console.error('[useLookups]', e);
		} finally {
			loading.value = false;
		}
	}

	function activeOnly(key) {
		const list = lookups.value?.[key];
		if (!Array.isArray(list)) return [];
		return list.filter((entry) => entry.active !== false);
	}

	const ready = computed(() => lookups.value !== null);

	return { lookups, loading, error, ready, load, activeOnly };
}
