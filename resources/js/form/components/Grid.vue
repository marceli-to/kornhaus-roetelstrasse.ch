<template>
	<div :class="['flex flex-col sm:grid sm:grid-cols-12 gap-30', /\bmb-/.test($attrs.class ?? '') ? '' : 'mb-40']">
		<slot />
	</div>
</template>
