<script setup>
import LocaleSwitcher from '@/Components/LocaleSwitcher.vue'
import { useI18n } from '@/i18n'
const { t } = useI18n()
import { ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'

const showPassword = ref(false)

const form = useForm({
  first_name: '',
  last_name: '',
  date_of_birth: '',
  nationality: '',
  position: '',
  strong_foot: '',
  height_cm: '',
  weight_kg: '',
  email: '',
  password: '',
  password_confirmation: '',
})


const handleSubmit = () => {
  form.post('/inscription/joueur')
}
</script>

<template>
  <div class="min-h-screen bg-gradient-to-br from-primary/10 via-background to-accent/10">
    <div class="flex justify-end mb-4"><LocaleSwitcher /></div>
    <div class="container mx-auto px-4 py-8">

      <!-- Header -->
      <div class="mb-8 text-center">
        <Link href="/" class="inline-block mb-4">
          <div class="flex items-center justify-center gap-2">
            <div class="w-10 h-10 bg-primary rounded-lg flex items-center justify-center">
              <svg class="w-6 h-6 text-primary-foreground" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4M6 3H4a2 2 0 00-2 2v3c0 3.314 2.686 6 6 6h8c3.314 0 6-2.686 6-6V5a2 2 0 00-2-2h-2M6 3V1m12 2V1M6 3h12" />
              </svg>
            </div>
            <span class="font-bold text-2xl">AfricaScout</span>
          </div>
        </Link>
        <h1 class="text-3xl md:text-4xl font-bold mb-2">{{ t('signup.player_heading') }}</h1>
        <p class="text-muted-foreground">Créez votre profil et commencez votre carrière internationale</p>
      </div>

      <!-- Form -->
      <div class="max-w-4xl mx-auto bg-card rounded-xl shadow-lg p-6 md:p-8">
        <form @submit.prevent="handleSubmit" class="space-y-6">

          <div v-if="Object.keys(form.errors).length" class="bg-red-50 border border-red-200 rounded-lg p-4">
            <p v-for="(error, key) in form.errors" :key="key" class="text-red-700 text-sm">{{ error }}</p>
          </div>

          <!-- Informations personnelles -->
          <div>
            <h2 class="text-xl font-semibold mb-4 flex items-center gap-2">
              <!-- User icon -->
              <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" />
                <circle cx="12" cy="7" r="4" />
              </svg>
              Informations Personnelles
            </h2>
            <div class="grid md:grid-cols-2 gap-4">

              <div>
                <label for="firstName" class="block mb-2">{{ t('signup.first_name') }}</label>
                <input
                  id="firstName"
                  v-model="form.first_name"
                  type="text"
                  class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                  required
                />
                <p v-if="form.errors.first_name" class="text-red-500 text-sm mt-1">{{ form.errors.first_name }}</p>
              </div>

              <div>
                <label for="lastName" class="block mb-2">{{ t('signup.last_name') }}</label>
                <input
                  id="lastName"
                  v-model="form.last_name"
                  type="text"
                  class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                  required
                />
                <p v-if="form.errors.last_name" class="text-red-500 text-sm mt-1">{{ form.errors.last_name }}</p>
              </div>

              <div>
                <label for="dateOfBirth" class="block mb-2">
                  <!-- Calendar icon -->
                  <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />
                    <line x1="16" y1="2" x2="16" y2="6" />
                    <line x1="8" y1="2" x2="8" y2="6" />
                    <line x1="3" y1="10" x2="21" y2="10" />
                  </svg>
                  Date de naissance *
                </label>
                <input
                  id="dateOfBirth"
                  v-model="form.date_of_birth"
                  type="date"
                  class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                  required
                />
                <p v-if="form.errors.date_of_birth" class="text-red-500 text-sm mt-1">{{ form.errors.date_of_birth }}</p>
              </div>

              <div>
                <label for="nationality" class="block mb-2">
                  <!-- MapPin icon -->
                  <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2C8.134 2 5 5.134 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.866-3.134-7-7-7z" />
                    <circle cx="12" cy="9" r="2.5" />
                  </svg>
                  Nationalité *
                </label>
                <select
                  id="nationality"
                  v-model="form.nationality"
                  class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                  required
                >
                  <option value="">Sélectionnez un pays</option>
                  <option value="BFA">Burkina Faso</option>
                  <option value="SEN">Sénégal</option>
                  <option value="CIV">Côte d'Ivoire</option>
                  <option value="NGA">Nigeria</option>
                  <option value="CMR">Cameroun</option>
                  <option value="GHA">Ghana</option>
                  <option value="MAR">Maroc</option>
                  <option value="DZA">Algérie</option>
                  <option value="TUN">Tunisie</option>
                  <option value="EGY">Égypte</option>
                  <option value="XXX">Autre</option>
                </select>
                <p v-if="form.errors.nationality" class="text-red-500 text-sm mt-1">{{ form.errors.nationality }}</p>
              </div>

            </div>
          </div>

          <!-- Informations sportives -->
          <div>
            <h2 class="text-xl font-semibold mb-4 flex items-center gap-2">
              <!-- Trophy icon -->
              <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4M6 3H4a2 2 0 00-2 2v3c0 3.314 2.686 6 6 6h8c3.314 0 6-2.686 6-6V5a2 2 0 00-2-2h-2M6 3V1m12 2V1M6 3h12" />
              </svg>
              Informations Sportives
            </h2>
            <div class="grid md:grid-cols-2 gap-4">

              <div>
                <label for="position" class="block mb-2">{{ t('signup.position_req') }}</label>
                <select
                  id="position"
                  v-model="form.position"
                  class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                  required
                >
                  <option value="">Sélectionnez une position</option>
                  <option value="GK">Gardien de but</option>
                  <option value="CB">Défenseur central</option>
                  <option value="LB">Latéral gauche</option>
                  <option value="RB">Latéral droit</option>
                  <option value="CDM">Milieu défensif</option>
                  <option value="CM">Milieu central</option>
                  <option value="CAM">Milieu offensif</option>
                  <option value="LW">Ailier gauche</option>
                  <option value="RW">Ailier droit</option>
                  <option value="ST">Attaquant</option>
                </select>
                <p v-if="form.errors.position" class="text-red-500 text-sm mt-1">{{ form.errors.position }}</p>
              </div>

              <div>
                <label for="preferredFoot" class="block mb-2">{{ t('signup.preferred_foot') }}</label>
                <select
                  id="preferredFoot"
                  v-model="form.strong_foot"
                  class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                  required
                >
                  <option value="">Sélectionnez</option>
                  <option value="left">Gauche</option>
                  <option value="right">Droit</option>
                  <option value="both">Deux pieds</option>
                </select>
                <p v-if="form.errors.strong_foot" class="text-red-500 text-sm mt-1">{{ form.errors.strong_foot }}</p>
              </div>

              <div>
                <label for="height" class="block mb-2">
                  <!-- Ruler icon -->
                  <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M3 12h18M3 18h18" />
                  </svg>
                  Taille (cm)
                </label>
                <input
                  id="height"
                  v-model="form.height_cm"
                  type="number"
                  placeholder="175"
                  min="140"
                  max="220"
                  class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                />
                <p v-if="form.errors.height_cm" class="text-red-500 text-sm mt-1">{{ form.errors.height_cm }}</p>
              </div>

              <div>
                <label for="weight" class="block mb-2">
                  <!-- Weight icon -->
                  <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="5" r="3" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 8h11l1.5 11H5L6.5 8z" />
                  </svg>
                  Poids (kg)
                </label>
                <input
                  id="weight"
                  v-model="form.weight_kg"
                  type="number"
                  placeholder="70"
                  min="40"
                  max="120"
                  class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                />
                <p v-if="form.errors.weight_kg" class="text-red-500 text-sm mt-1">{{ form.errors.weight_kg }}</p>
              </div>

            </div>
          </div>

          <!-- Informations de compte -->
          <div>
            <h2 class="text-xl font-semibold mb-4 flex items-center gap-2">
              <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0110 0v4" />
              </svg>
              Informations de Compte
            </h2>
            <div class="space-y-4">

              <div>
                <label for="email" class="block mb-2">
                  <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                  </svg>
                  Email *
                </label>
                <input
                  id="email"
                  v-model="form.email"
                  type="email"
                  class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                  required
                />
                <p v-if="form.errors.email" class="text-red-500 text-sm mt-1">{{ form.errors.email }}</p>
              </div>

              <div class="grid md:grid-cols-2 gap-4">
                <div>
                  <label for="password" class="block mb-2">{{ t('signup.password') }}</label>
                  <div class="relative">
                    <input
                      id="password"
                      v-model="form.password"
                      :type="showPassword ? 'text' : 'password'"
                      class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary pr-10"
                      required
                    />
                    <button
                      type="button"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground"
                      @click="showPassword = !showPassword"
                    >
                      <svg v-if="showPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                      </svg>
                      <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    </button>
                  </div>
                  <p v-if="form.errors.password" class="text-red-500 text-sm mt-1">{{ form.errors.password }}</p>
                </div>

                <div>
                  <label for="confirmPassword" class="block mb-2">{{ t('signup.confirm_password') }}</label>
                  <input
                    id="confirmPassword"
                    v-model="form.password_confirmation"
                    :type="showPassword ? 'text' : 'password'"
                    class="w-full px-4 py-2 bg-input-background rounded-lg border border-border focus:outline-none focus:ring-2 focus:ring-primary"
                    required
                  />
                  <p v-if="form.errors.password_confirmation" class="text-red-500 text-sm mt-1">{{ form.errors.password_confirmation }}</p>
                </div>
              </div>

            </div>
          </div>

          <p class="text-sm text-muted-foreground">En créant ce compte, vous déclarez être un joueur libre, sans contrat avec un club.</p>

          <!-- Submit -->
          <div class="pt-4">
            <button
              type="submit"
              :disabled="form.processing"
              class="w-full bg-primary text-primary-foreground py-3 rounded-lg hover:opacity-90 transition-opacity disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {{ form.processing ? 'Création en cours...' : 'Créer mon profil joueur' }}
            </button>
            <p class="text-center mt-4 text-sm text-muted-foreground">
              Vous avez déjà un compte ?
              <Link href="/login" class="text-primary hover:underline">Se connecter</Link>
            </p>
          </div>

        </form>
      </div>

      <!-- Footer links -->
      <div class="mt-8 text-center space-y-2">
        <p class="text-sm text-muted-foreground">Vous êtes un recruteur ou un club ?</p>
        <div class="flex justify-center gap-4">
          <Link href="/inscription/agent" class="text-accent hover:underline">Inscription Recruteur</Link>
          <Link href="/inscription/club" class="text-accent hover:underline">Inscription Club</Link>
        </div>
      </div>

    </div>
  </div>
</template>