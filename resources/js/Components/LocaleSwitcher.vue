<script setup>
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const page = usePage()
const currentLocale = computed(() => page.props.locale || 'fr')

const switchLocale = (locale) => {
  if (locale === currentLocale.value) return
  router.post('/web/locale', { locale }, {
    preserveScroll: true,
    preserveState: true,
  })
}
</script>

<template>
  <div class="inline-flex rounded-lg border p-0.5 text-xs font-medium">
    <button
      type="button"
      :class="currentLocale === 'fr' ? 'bg-black text-white rounded-md px-2 py-1' : 'px-2 py-1'"
      @click="switchLocale('fr')"
    >
      FR
    </button>
    <button
      type="button"
      :class="currentLocale === 'en' ? 'bg-black text-white rounded-md px-2 py-1' : 'px-2 py-1'"
      @click="switchLocale('en')"
    >
      EN
    </button>
  </div>
</template>
