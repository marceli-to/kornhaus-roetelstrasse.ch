<template>
	<label :for="id" class="relative block cursor-pointer select-none pl-40 hyphens-auto">
		<input
			:id="id"
			type="checkbox"
			:value="value"
			:checked="isChecked"
			@change="$emit('update', value)"
			class="peer absolute opacity-0 w-0 h-0"
		/>
		<span class="absolute left-0 top-2 w-24 h-24 border border-charcoal flex items-center justify-center peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 [&>svg]:hidden peer-checked:[&>svg]:block">
			<svg width="23" height="19" viewBox="0 0 23 19" fill="none" class="w-14 h-auto" aria-hidden="true">
				<path d="M22.92 4.304L19.157 0.541003L8.668 11.03L3.922 6.284L0.158997 10.047L8.66699 18.555L22.92 4.304Z" fill="currentColor"/>
			</svg>
		</span>
		<slot name="label"></slot>
	</label>
</template>
<script>
export default {
	props: {
		id: { type: String, default: '' },
		modelValue: { type: [String, Number, Array, Boolean], default: '' },
		value: { type: [String, Number], default: '' },
	},
	emits: ['update'],
	computed: {
		// Reflects modelValue, so a watcher that unchecks also updates the box
		isChecked() {
			if (Array.isArray(this.modelValue)) {
				return this.modelValue.includes(this.value);
			}
			return this.modelValue === this.value || this.modelValue === true;
		},
	},
};
</script>
