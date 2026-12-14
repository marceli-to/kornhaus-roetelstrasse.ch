<template>
	<label :class="[error ? 'text-red-700' : '', 'block', /\bmb-/.test($attrs.class ?? '') ? '' : 'mb-8']">
		<slot />
		<span v-if="required" aria-hidden="true"> *</span>
	</label>
</template>
<script>
export default {
	props: {
		required: { type: Boolean, default: true },
		error: { type: Boolean, default: false },
	},
};
</script>
