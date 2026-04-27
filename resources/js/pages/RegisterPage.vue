<template>
  <div class="auth-page">
    <div class="auth-card">
      <div class="auth-logo">
        <div class="logo-icon logo-icon--lg">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M12 2L2 7l10 5 10-5-10-5z"/>
            <path d="M2 17l10 5 10-5"/>
            <path d="M2 12l10 5 10-5"/>
          </svg>
        </div>
        <span class="logo-text logo-text--lg">DevFlow</span>
      </div>

      <h1 class="auth-title">Rejoignez DevFlow</h1>
      <p class="auth-subtitle">La communauté des développeurs francophones</p>

      <form @submit.prevent="submit" class="auth-form">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Nom complet</label>
            <input
              v-model="form.name"
              type="text"
              class="form-input"
              :class="{ 'form-input--error': errors.name }"
              placeholder="Alice Martin"
              autocomplete="name"
              required
            />
            <span v-if="errors.name" class="form-error">{{ errors.name }}</span>
          </div>

          <div class="form-group">
            <label class="form-label">Nom d'utilisateur</label>
            <input
              v-model="form.username"
              type="text"
              class="form-input"
              :class="{ 'form-input--error': errors.username }"
              placeholder="alice_dev"
              autocomplete="username"
              required
            />
            <span v-if="errors.username" class="form-error">{{ errors.username }}</span>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Adresse email</label>
          <input
            v-model="form.email"
            type="email"
            class="form-input"
            :class="{ 'form-input--error': errors.email }"
            placeholder="alice@exemple.com"
            autocomplete="email"
            required
          />
          <span v-if="errors.email" class="form-error">{{ errors.email }}</span>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Mot de passe</label>
            <input
              v-model="form.password"
              type="password"
              class="form-input"
              :class="{ 'form-input--error': errors.password }"
              placeholder="Min. 8 caractères"
              autocomplete="new-password"
              required
            />
            <span v-if="errors.password" class="form-error">{{ errors.password }}</span>
          </div>

          <div class="form-group">
            <label class="form-label">Confirmation</label>
            <input
              v-model="form.password_confirmation"
              type="password"
              class="form-input"
              placeholder="Répétez le mot de passe"
              autocomplete="new-password"
              required
            />
          </div>
        </div>

        <div v-if="globalError" class="alert-error">
          <svg style="width:16px;height:16px;flex-shrink:0;margin-top:1px" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
          </svg>
          {{ globalError }}
        </div>

        <button type="submit" class="btn-primary btn-full btn-lg" :disabled="loading">
          <span v-if="loading" class="spinner-sm"></span>
          <span v-else>Créer mon compte</span>
        </button>

        <p style="font-size:.75rem;color:var(--txt-faint);text-align:center;line-height:1.5">
          En vous inscrivant, vous acceptez nos conditions d'utilisation et notre politique de confidentialité.
        </p>
      </form>

      <div class="auth-divider"><span>ou</span></div>

      <p class="auth-switch">
        Déjà un compte ?
        <RouterLink to="/login" class="link">Se connecter →</RouterLink>
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()

const form = ref({ name: '', username: '', email: '', password: '', password_confirmation: '' })
const errors = ref({})
const globalError = ref('')
const loading = ref(false)

async function submit() {
  errors.value = {}
  globalError.value = ''
  loading.value = true
  try {
    await auth.register(form.value)
    router.push('/')
  } catch (e) {
    const errs = e.response?.data?.errors
    if (errs) Object.keys(errs).forEach(k => { errors.value[k] = errs[k][0] })
    else globalError.value = e.response?.data?.message || 'Une erreur est survenue.'
  } finally {
    loading.value = false
  }
}
</script>
