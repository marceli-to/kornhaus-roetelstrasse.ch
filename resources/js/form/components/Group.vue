<template>
	<div :class="['relative', /col-span-/.test($attrs.class ?? '') ? '' : 'col-span-6']">
		<slot />
		<div v-if="message" class="text-red-700 text-xs lg:text-sm mt-8">{{ message }}</div>
	</div>
</template>
<script>
export default {
	props: {
		error: { type: Boolean, default: null },
		message: { type: String, default: '' },
	},
};
</script>
