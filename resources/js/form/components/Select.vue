<template>
	<div class="relative">
		<select
			v-bind="$attrs"
			:id="id"
			:value="toStringValue(modelValue)"
			@change="update"
			:class="[error ? 'border-red-700' : 'border-charcoal/40', 'appearance-none bg-white border focus:outline-none focus:border-charcoal pl-12 pr-44 py-10 w-full']"
		>
			<option v-for="(option, idx) in options" :key="idx" :value="toStringValue(option.value)">
				{{ option.label }}
			</option>
		</select>
		<svg class="pointer-events-none absolute right-16 top-1/2 -translate-y-1/2 w-14 h-auto" viewBox="0 0 14 8" fill="none" aria-hidden="true">
			<path d="M1 1l6 6 6-6" stroke="currentColor" stroke-width="1.5" />
		</svg>
	</div>
</template>
<script>
export default {
	// Listeners like @focus belong on the select, not the wrapper
	inheritAttrs: false,
	props: {
		id: { type: String, default: '' },
		modelValue: { default: null },
		options: { type: Array, default: () => [] },
		error: { type: Boolean, default: false },
	},
	emits: ['update:modelValue'],
	methods: {
		toStringValue(v) {
			return v === null || v === undefined ? '' : String(v);
		},
		// Emits the option's own value, so booleans and null survive the round trip
		update(event) {
			const str = event.target.value;
			const option = this.options.find((o) => this.toStringValue(o.value) === str);
			this.$emit('update:modelValue', option ? option.value : str);
		},
	},
};
</script>
