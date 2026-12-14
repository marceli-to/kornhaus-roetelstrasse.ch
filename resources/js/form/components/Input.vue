<template>
	<input
		:id="id"
		:type="type"
		:value="modelValue"
		:placeholder="placeholder"
		@input="$emit('update:modelValue', $event.target.value)"
		:class="[error ? 'border-red-700' : 'border-charcoal/40', 'bg-white border focus:outline-none focus:border-charcoal px-12 py-10 w-full']"
	/>
</template>
<script>
export default {
	props: {
		id: { type: String, default: '' },
		modelValue: { type: [String, Number], default: '' },
		type: { type: String, default: 'text' },
		placeholder: { type: String, default: '' },
		error: { type: Boolean, default: false },
	},
	emits: ['update:modelValue'],
};
</script>
