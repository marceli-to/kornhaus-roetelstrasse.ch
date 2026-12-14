<template>
	<select
		:id="id"
		:value="toStringValue(modelValue)"
		@change="update"
		:class="[error ? 'border-red-700' : 'border-charcoal/40', 'bg-white border focus:outline-none focus:border-charcoal px-12 py-10 w-full']"
	>
		<option v-for="(option, idx) in options" :key="idx" :value="toStringValue(option.value)">
			{{ option.label }}
		</option>
	</select>
</template>
<script>
export default {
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
