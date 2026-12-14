<template>
	<textarea
		:id="id"
		:value="modelValue"
		@input="$emit('update:modelValue', $event.target.value)"
		:class="[error ? 'border-red-700' : 'border-charcoal/40', 'bg-white border focus:outline-none focus:border-charcoal px-12 py-10 w-full min-h-150 xl:min-h-250']">
	</textarea>
</template>
<script>
export default {
	props: {
		id: { type: String, default: '' },
		modelValue: { type: [String, Number], default: '' },
		error: { type: Boolean, default: false },
	},
	emits: ['update:modelValue'],
};
</script>
